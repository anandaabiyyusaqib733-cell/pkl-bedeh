import assert from 'node:assert/strict';
import test from 'node:test';
import { attendancePage } from '../../resources/js/attendance.js';

const companyLocation = {
    status: 'configured',
    latitude: -6.2,
    longitude: 106.8,
    radius_meters: 100,
};

function createAttendancePage(record = null, checkInUrl = '', checkOutUrl = '', browser = {}, location = companyLocation) {
    return attendancePage(record, checkInUrl, checkOutUrl, browser, location, 50);
}

function createWindow() {
    const listeners = new Map();
    const location = {
        reloadCount: 0,
        reload() {
            this.reloadCount++;
        },
    };

    return {
        isSecureContext: true,
        location,
        addEventListener(event, listener) {
            listeners.set(event, listener);
        },
        removeEventListener(event, listener) {
            if (listeners.get(event) === listener) {
                listeners.delete(event);
            }
        },
        dispatch(event) {
            listeners.get(event)?.();
        },
        hasListener(event) {
            return listeners.has(event);
        },
    };
}

function createStream() {
    const tracks = Array.from({ length: 2 }, () => ({
        stopped: false,
        stop() {
            this.stopped = true;
        },
    }));

    return {
        tracks,
        getTracks() {
            return tracks;
        },
    };
}

function createVideoRefs() {
    return {
        video: {
            srcObject: null,
            videoWidth: 640,
            muted: false,
            play: () => Promise.resolve(),
        },
        canvas: {
            width: 0,
            height: 0,
            getContext: () => ({ drawImage() {} }),
            toBlob(callback) {
                callback(null);
            },
        },
    };
}

test('stops every late camera track when capture closes during the permission prompt', async () => {
    let resolveCamera;
    let geolocationCalls = 0;
    const page = createWindow();
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: page,
        mediaDevices: {
            getUserMedia: () => new Promise((resolve) => {
                resolveCamera = resolve;
            }),
        },
        geolocation: {
            getCurrentPosition() {
                geolocationCalls++;
            },
        },
    });
    component.$refs = createVideoRefs();

    const opening = component.openCapture('checkIn');
    component.closeCapture();
    const stream = createStream();
    resolveCamera(stream);
    await opening;

    assert.equal(component.captureOpen, false);
    assert.equal(component.stream, null);
    assert.equal(component.$refs.video.srcObject, null);
    assert.equal(geolocationCalls, 0);
    assert.equal(stream.tracks.every((track) => track.stopped), true);
});

test('stops active tracks on pagehide and Alpine component destruction', async () => {
    const page = createWindow();
    const stream = createStream();
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: page,
        mediaDevices: { getUserMedia: async () => stream },
        geolocation: { getCurrentPosition() {} },
    });
    component.$refs = createVideoRefs();
    component.init();

    await component.openCapture('checkIn');
    assert.equal(page.hasListener('pagehide'), true);

    page.dispatch('pagehide');
    assert.equal(component.captureOpen, false);
    assert.equal(component.$refs.video.srcObject, null);
    assert.equal(stream.tracks.every((track) => track.stopped), true);

    component.destroy();
    assert.equal(page.hasListener('pagehide'), false);
});

test('clears stale coordinates and ignores a location callback after capture closes', async () => {
    let resolveLocation;
    const stream = createStream();
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        mediaDevices: { getUserMedia: async () => stream },
        geolocation: {
            getCurrentPosition(success) {
                resolveLocation = success;
            },
        },
    });
    component.$refs = createVideoRefs();
    component.coordinates = { latitude: 1, longitude: 2, accuracy: 3 };

    await component.openCapture('checkIn');
    assert.equal(component.coordinates, null);

    component.closeCapture();
    resolveLocation({ coords: { latitude: -6.2, longitude: 106.8, accuracy: 10 } });

    assert.equal(component.coordinates, null);
    assert.equal(component.locationMessage, 'Lokasi belum diambil.');
    assert.equal(stream.tracks.every((track) => track.stopped), true);
});

test('does not create a preview when canvas encoding returns null', async () => {
    let createObjectUrlCalls = 0;
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        mediaDevices: { getUserMedia: async () => createStream() },
        geolocation: { getCurrentPosition() {} },
        createObjectURL() {
            createObjectUrlCalls++;
            return 'blob:attendance';
        },
    });
    component.$refs = createVideoRefs();

    await component.openCapture('checkIn');
    component.takePhoto();

    assert.equal(component.photoBlob, null);
    assert.equal(component.photoPreview, null);
    assert.equal(createObjectUrlCalls, 0);
    assert.equal(component.cameraError, 'Foto gagal dibuat. Silakan ambil ulang.');
});

test('requires a server status refresh after a network error and never retries automatically', async () => {
    let fetchCalls = 0;
    const page = createWindow();
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: page,
        document: { querySelector: () => ({ content: 'csrf-token' }) },
        mediaDevices: {},
        geolocation: {},
        FormData: class {
            append() {}
        },
        AbortController: class {
            signal = {};
            abort() {}
        },
        setTimeout: () => 1,
        clearTimeout() {},
        async fetch() {
            fetchCalls++;
            throw new TypeError('internal network detail');
        },
    });
    component.captureOpen = true;
    component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 10 };
    component.photoBlob = {};
    component.photoPreview = 'blob:attendance';

    await component.submit();

    assert.equal(component.submissionUnknown, true);
    assert.equal(component.submitting, false);
    assert.equal(component.submitError.includes('internal network detail'), false);
    assert.equal(fetchCalls, 1);

    await component.submit();
    assert.equal(fetchCalls, 1);

    component.refreshStatus();
    assert.equal(page.location.reloadCount, 1);
});

test('marks a request aborted by its timeout as ambiguous', async () => {
    let rejectRequest;
    let triggerTimeout;
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        document: { querySelector: () => ({ content: 'csrf-token' }) },
        mediaDevices: {},
        geolocation: {},
        FormData: class {
            append() {}
        },
        AbortController: class {
            signal = {};
            abort() {
                rejectRequest(new Error('aborted'));
            }
        },
        setTimeout(callback) {
            triggerTimeout = callback;
            return 1;
        },
        clearTimeout() {},
        fetch() {
            return new Promise((resolve, reject) => {
                rejectRequest = reject;
            });
        },
    });
    component.captureOpen = true;
    component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 10 };
    component.photoBlob = {};

    const submission = component.submit();
    triggerTimeout();
    await submission;

    assert.equal(component.submissionUnknown, true);
    assert.match(component.submitError, /Waktu tunggu habis/);
});

test('shows field validation messages instead of a generic response message', async () => {
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        document: { querySelector: () => ({ content: 'csrf-token' }) },
        mediaDevices: {},
        geolocation: {},
        FormData: class {
            append() {}
        },
        AbortController: class {
            signal = {};
            abort() {}
        },
        setTimeout: () => 1,
        clearTimeout() {},
        async fetch() {
            return {
                ok: false,
                status: 422,
                async json() {
                    return {
                        message: 'The given data was invalid.',
                        errors: { photo: ['Foto harus berupa gambar.'] },
                    };
                },
            };
        },
    });
    component.captureOpen = true;
    component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 10 };
    component.photoBlob = {};

    await component.submit();

    assert.equal(component.submissionUnknown, false);
    assert.equal(component.submitError, 'Foto harus berupa gambar.');
});

test('allows an accurate fix at 50 meters and blocks a fix at 51 meters', () => {
    const component = createAttendancePage();
    component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 50 };
    assert.equal(component.locationAllowed, true);

    component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 51 };
    assert.equal(component.locationAllowed, false);
    assert.match(component.geofenceStatusMessage, /Akurasi GPS tidak memadai/);
});

test('blocks a location outside the configured radius', async () => {
    let fetchCalls = 0;
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        fetch: async () => {
            fetchCalls++;
        },
    });
    component.captureOpen = true;
    component.coordinates = { latitude: -6.198, longitude: 106.8, accuracy: 5 };
    component.photoBlob = {};

    await component.submit();

    assert.equal(component.locationAllowed, false);
    assert.match(component.geofenceStatusMessage, /Di luar jangkauan/);
    assert.equal(fetchCalls, 0);
});

test('explains denied location permission and offers a retry after GPS timeout', async () => {
    let locationCalls = 0;
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        mediaDevices: { getUserMedia: async () => createStream() },
        geolocation: {
            getCurrentPosition(success, error, options) {
                locationCalls++;
                assert.equal(options.maximumAge, 0);

                if (locationCalls === 1) {
                    error({ code: 1 });
                } else if (locationCalls === 2) {
                    error({ code: 3 });
                } else if (locationCalls === 3) {
                    success({ coords: { latitude: -6.2, longitude: 106.8, accuracy: 30 } });
                } else {
                    error({ code: 2 });
                }
            },
        },
    });
    component.$refs = createVideoRefs();

    await component.openCapture('checkIn');
    assert.equal(component.gpsStatus, 'Izin lokasi ditolak');
    assert.match(component.locationMessage, /Ubah izin lokasi/);

    component.requestLocation();
    assert.match(component.locationMessage, /timeout/);

    component.requestLocation();
    assert.equal(component.gpsStatus, 'Lokasi berhasil didapatkan');
    assert.equal(component.locationAllowed, true);

    component.requestLocation();
    assert.equal(component.gpsStatus, 'GPS tidak tersedia');
    assert.match(component.locationMessage, /Aktifkan layanan lokasi/);
});

test('fails closed when the company location is not configured', async () => {
    const component = createAttendancePage(null, '/check-in', '/check-out', {}, {
        status: 'location_not_configured',
        name: 'Company',
        radius_meters: 100,
    });

    await component.openCapture('checkIn');

    assert.equal(component.canOpenCapture, false);
    assert.equal(component.captureOpen, false);
    assert.match(component.companyLocationMessage, /belum dikonfigurasi/);
});

test('shows check-in motivation only after a successful response and reloads after dismissal', async () => {
    const timers = [];
    const page = createWindow();
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: page,
        document: { querySelector: () => ({ content: 'csrf-token' }) },
        FormData: class {
            append() {}
        },
        AbortController: class {
            signal = {};
            abort() {}
        },
        setTimeout(callback, delay) {
            timers.push({ callback, delay });
            return timers.length;
        },
        clearTimeout() {},
        async fetch(url) {
            assert.equal(url, '/check-in');

            return {
                ok: true,
                async json() {
                    return {
                        data: { id: 1 },
                        motivation: {
                            title: 'Check-in Berhasil',
                            message: 'Satu langkah berani hari ini bisa membuka banyak kesempatan.',
                            button_label: 'Lanjutkan',
                        },
                    };
                },
            };
        },
    });
    component.$refs = { motivationButton: { focus() {} } };
    component.captureOpen = true;
    component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 10 };
    component.photoBlob = {};
    component.photoPreview = 'blob:attendance';

    await component.submit();

    assert.equal(component.motivationOpen, true);
    assert.equal(component.motivation.title, 'Check-in Berhasil');
    assert.equal(component.captureOpen, false);
    assert.equal(component.submitting, false);
    assert.equal(page.location.reloadCount, 0);

    component.dismissMotivation();
    assert.equal(component.motivationOpen, false);
    timers.find(({ delay }) => delay === 180).callback();
    assert.equal(page.location.reloadCount, 1);
});

test('shows check-out motivation from the successful check-out response', async () => {
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        document: { querySelector: () => ({ content: 'csrf-token' }) },
        FormData: class {
            append() {}
        },
        AbortController: class {
            signal = {};
            abort() {}
        },
        setTimeout: () => 1,
        clearTimeout() {},
        async fetch(url) {
            assert.equal(url, '/check-out');

            return {
                ok: true,
                async json() {
                    return {
                        data: { id: 1 },
                        motivation: {
                            title: 'Check-out Berhasil',
                            message: 'Terima kasih sudah berusaha hari ini; kerja kerasmu berarti.',
                            button_label: 'Selesai',
                        },
                    };
                },
            };
        },
    });
    component.action = 'checkOut';
    component.captureOpen = true;
    component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 10 };
    component.photoBlob = {};

    await component.submit();

    assert.equal(component.motivationOpen, true);
    assert.equal(component.motivation.title, 'Check-out Berhasil');
    assert.equal(component.motivation.button_label, 'Selesai');
    assert.equal(component.captureOpen, false);
});

test('does not show motivation for a failed or incomplete attendance response', async (context) => {
    const cases = [
        {
            name: 'failed response',
            response: {
                ok: false,
                status: 422,
                async json() {
                    return { message: 'Presensi gagal.' };
                },
            },
            expectedUnknown: false,
        },
        {
            name: 'incomplete success response',
            response: {
                ok: true,
                async json() {
                    return { data: { id: 1 } };
                },
            },
            expectedUnknown: true,
        },
    ];

    for (const testCase of cases) {
        await context.test(testCase.name, async () => {
            const component = createAttendancePage(null, '/check-in', '/check-out', {
                window: createWindow(),
                document: { querySelector: () => ({ content: 'csrf-token' }) },
                FormData: class {
                    append() {}
                },
                AbortController: class {
                    signal = {};
                    abort() {}
                },
                setTimeout: () => 1,
                clearTimeout() {},
                async fetch() {
                    return testCase.response;
                },
            });
            component.captureOpen = true;
            component.coordinates = { latitude: -6.2, longitude: 106.8, accuracy: 10 };
            component.photoBlob = {};

            await component.submit();

            assert.equal(component.motivationOpen, false);
            assert.equal(component.motivation, null);
            assert.equal(component.submissionUnknown, testCase.expectedUnknown);
        });
    }
});

test('does not send attendance or show motivation when GPS is unavailable', async () => {
    let fetchCalls = 0;
    const component = createAttendancePage(null, '/check-in', '/check-out', {
        window: createWindow(),
        fetch: async () => {
            fetchCalls++;
        },
    });
    component.captureOpen = true;
    component.photoBlob = {};

    await component.submit();

    assert.equal(fetchCalls, 0);
    assert.equal(component.motivationOpen, false);
    assert.equal(component.motivation, null);
});
