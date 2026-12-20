const submissionTimeout = 30_000;

function stopTracks(stream) {
    if (stream) {
        stream.getTracks().forEach((track) => track.stop());
    }
}

function cameraErrorMessage(error) {
    switch (error?.name) {
        case 'NotAllowedError':
        case 'SecurityError':
            return 'Izin kamera ditolak atau kamera memerlukan koneksi HTTPS.';
        case 'NotFoundError':
        case 'OverconstrainedError':
            return 'Kamera tidak tersedia.';
        case 'NotReadableError':
        case 'AbortError':
            return 'Kamera sedang digunakan atau tidak dapat dibuka.';
        default:
            return 'Kamera tidak dapat dibuka. Periksa izin dan ketersediaan kamera.';
    }
}

function distanceMeters(latitude1, longitude1, latitude2, longitude2) {
    const toRadians = (degrees) => degrees * Math.PI / 180;
    const latitudeDelta = toRadians(latitude2 - latitude1);
    const longitudeDelta = toRadians(longitude2 - longitude1);
    const latitude1Radians = toRadians(latitude1);
    const latitude2Radians = toRadians(latitude2);
    const a = Math.min(1, Math.max(
        0,
        Math.sin(latitudeDelta / 2) ** 2
            + Math.cos(latitude1Radians) * Math.cos(latitude2Radians) * Math.sin(longitudeDelta / 2) ** 2,
    ));

    return 6_371_000 * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
}

function validMotivationPayload(motivation, action) {
    const expectedTitle = action === 'checkIn' ? 'Check-in Berhasil' : 'Check-out Berhasil';
    const expectedButtonLabel = action === 'checkIn' ? 'Lanjutkan' : 'Selesai';

    return motivation
        && motivation.title === expectedTitle
        && typeof motivation.message === 'string'
        && motivation.message.trim().length > 0
        && motivation.button_label === expectedButtonLabel;
}

export function attendancePage(
    record = null,
    checkInUrl = '',
    checkOutUrl = '',
    browser = {},
    companyLocation = null,
    maximumGpsAccuracyMeters = 50,
) {
    const hasBrowserOverride = (key) => Object.prototype.hasOwnProperty.call(browser, key);
    const mediaDevices = hasBrowserOverride('mediaDevices') ? browser.mediaDevices : globalThis.navigator?.mediaDevices;
    const geolocation = hasBrowserOverride('geolocation') ? browser.geolocation : globalThis.navigator?.geolocation;
    const page = hasBrowserOverride('window') ? browser.window : globalThis.window;
    const document = hasBrowserOverride('document') ? browser.document : globalThis.document;
    const fetchRequest = browser.fetch ?? globalThis.fetch?.bind(globalThis);
    const FormDataConstructor = browser.FormData ?? globalThis.FormData;
    const AbortControllerConstructor = browser.AbortController ?? globalThis.AbortController;
    const createObjectURL = browser.createObjectURL ?? globalThis.URL?.createObjectURL?.bind(globalThis.URL);
    const revokeObjectURL = browser.revokeObjectURL ?? globalThis.URL?.revokeObjectURL?.bind(globalThis.URL);
    const setTimer = browser.setTimeout ?? globalThis.setTimeout;
    const clearTimer = browser.clearTimeout ?? globalThis.clearTimeout;
    let captureGeneration = 0;
    let pageHideHandler = null;
    const locationConfiguration = companyLocation ?? { status: 'location_not_configured' };

    return {
        action: record?.checked_in_at && !record?.checked_out_at ? 'checkOut' : 'checkIn',
        companyLocation: locationConfiguration,
        maximumGpsAccuracyMeters,
        captureOpen: false,
        photoPreview: null,
        photoBlob: null,
        coordinates: null,
        stream: null,
        cameraError: '',
        gpsStatus: 'GPS belum diaktifkan',
        locationMessage: 'Lokasi belum diambil.',
        message: '',
        submitError: '',
        submitting: false,
        submissionUnknown: false,
        motivation: null,
        motivationOpen: false,

        get completed() {
            return !!record?.checked_out_at;
        },

        get companyLocationConfigured() {
            return this.companyLocation.status === 'configured'
                && Number.isFinite(this.companyLocation.latitude)
                && Number.isFinite(this.companyLocation.longitude)
                && Number.isFinite(this.companyLocation.radius_meters)
                && this.companyLocation.latitude >= -90
                && this.companyLocation.latitude <= 90
                && this.companyLocation.longitude >= -180
                && this.companyLocation.longitude <= 180
                && this.companyLocation.radius_meters > 0;
        },

        get companyLocationStatusLabel() {
            if (this.companyLocation.status === 'no_active_placement') {
                return 'Penempatan belum aktif';
            }

            return this.companyLocationConfigured ? 'Siap digunakan' : 'Belum dikonfigurasi';
        },

        get companyLocationMessage() {
            if (this.companyLocation.status === 'no_active_placement') {
                return 'Belum ada penempatan PKL yang berlaku pada tanggal ini. Presensi belum dapat dilakukan.';
            }

            if (!this.companyLocationConfigured) {
                return 'Lokasi perusahaan belum dikonfigurasi. Presensi tidak dapat dilakukan sampai lokasi tersedia.';
            }

            return 'Check-in dan check-out hanya dapat dilakukan dalam radius lokasi perusahaan.';
        },

        get canOpenCapture() {
            return !this.completed && !this.submissionUnknown && !this.submitting && this.companyLocationConfigured;
        },

        get distance() {
            if (
                !this.companyLocationConfigured
                || !this.coordinates
                || !Number.isFinite(this.coordinates.latitude)
                || !Number.isFinite(this.coordinates.longitude)
                || this.coordinates.latitude < -90
                || this.coordinates.latitude > 90
                || this.coordinates.longitude < -180
                || this.coordinates.longitude > 180
            ) {
                return null;
            }

            return distanceMeters(
                this.companyLocation.latitude,
                this.companyLocation.longitude,
                this.coordinates.latitude,
                this.coordinates.longitude,
            );
        },

        get locationAllowed() {
            return this.companyLocationConfigured
                && this.coordinates !== null
                && Number.isFinite(this.coordinates.accuracy)
                && this.coordinates.accuracy >= 0
                && this.coordinates.accuracy <= this.maximumGpsAccuracyMeters
                && this.distance !== null
                && this.distance <= this.companyLocation.radius_meters;
        },

        get distanceLabel() {
            return this.distance === null ? 'Belum tersedia' : `${this.distance.toFixed(1)} meter`;
        },

        get accuracyLabel() {
            return this.coordinates ? `${this.coordinates.accuracy.toFixed(1)} meter` : 'Belum tersedia';
        },

        get geofenceStatusMessage() {
            if (!this.companyLocationConfigured) {
                return this.companyLocationMessage;
            }

            if (!this.coordinates) {
                return 'Jarak dari perusahaan akan ditampilkan setelah lokasi berhasil didapatkan.';
            }

            if (this.coordinates.accuracy > this.maximumGpsAccuracyMeters) {
                return `Akurasi GPS tidak memadai. Ambil lokasi ulang (maksimal ${this.maximumGpsAccuracyMeters} meter).`;
            }

            return this.locationAllowed
                ? 'Anda berada dalam jangkauan presensi.'
                : 'Di luar jangkauan. Silakan menuju lokasi perusahaan untuk melakukan presensi.';
        },

        get statusLabel() {
            return this.completed ? 'Selesai' : record?.checked_in_at ? 'Sudah check-in' : 'Belum check-in';
        },

        get checkInAt() {
            return record?.checked_in_at
                ? new Date(record.checked_in_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                : '-';
        },

        get checkOutAt() {
            return record?.checked_out_at
                ? new Date(record.checked_out_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })
                : '-';
        },

        get locationLabel() {
            return record?.check_out_location_status || record?.check_in_location_status || 'Belum ada';
        },

        init() {
            if (page?.addEventListener) {
                pageHideHandler = () => this.closeCapture();
                page.addEventListener('pagehide', pageHideHandler);
            }
        },

        destroy() {
            this.closeCapture();

            if (pageHideHandler && page?.removeEventListener) {
                page.removeEventListener('pagehide', pageHideHandler);
                pageHideHandler = null;
            }
        },

        isCurrentCapture(generation) {
            return this.captureOpen && generation === captureGeneration;
        },

        async openCapture(action) {
            if (!this.canOpenCapture) {
                return;
            }

            this.closeCapture();
            const generation = ++captureGeneration;
            this.action = action;
            this.captureOpen = true;
            this.cameraError = '';
            this.submitError = '';
            this.coordinates = null;
            this.gpsStatus = 'Meminta izin lokasi';
            this.locationMessage = 'Mengambil lokasi...';

            if (page?.isSecureContext === false) {
                this.cameraError = 'Kamera memerlukan koneksi HTTPS.';
            } else if (!mediaDevices || typeof mediaDevices.getUserMedia !== 'function') {
                this.cameraError = 'Browser ini tidak mendukung akses kamera.';
            } else {
                try {
                    const stream = await mediaDevices.getUserMedia({
                        video: { facingMode: 'user' },
                        audio: false,
                    });

                    if (!this.isCurrentCapture(generation)) {
                        stopTracks(stream);

                        return;
                    }

                    this.stream = stream;
                    const video = this.$refs?.video;

                    if (video) {
                        video.srcObject = stream;
                        video.muted = true;
                        const playback = video.play?.();
                        playback?.catch(() => {
                            if (this.isCurrentCapture(generation)) {
                                this.cameraError = 'Pratinjau kamera tidak dapat diputar. Coba buka ulang kamera.';
                            }
                        });
                    }
                } catch (error) {
                    if (this.isCurrentCapture(generation)) {
                        this.cameraError = cameraErrorMessage(error);
                    }
                }
            }

            if (!this.isCurrentCapture(generation)) {
                return;
            }

            this.requestLocation();
        },

        requestLocation() {
            if (!this.captureOpen || this.submitting) {
                return;
            }

            const generation = captureGeneration;
            this.coordinates = null;
            this.gpsStatus = 'Meminta izin lokasi';
            this.locationMessage = 'Mengambil lokasi...';

            if (!geolocation || typeof geolocation.getCurrentPosition !== 'function') {
                this.gpsStatus = 'Terjadi kesalahan GPS';
                this.locationMessage = 'Browser tidak mendukung GPS.';

                return;
            }

            try {
                geolocation.getCurrentPosition(
                    (position) => {
                        if (!this.isCurrentCapture(generation)) {
                            return;
                        }

                        const { latitude, longitude, accuracy } = position?.coords ?? {};
                        if (
                            !Number.isFinite(latitude)
                            || !Number.isFinite(longitude)
                            || !Number.isFinite(accuracy)
                            || latitude < -90
                            || latitude > 90
                            || longitude < -180
                            || longitude > 180
                            || accuracy < 0
                        ) {
                            this.coordinates = null;
                            this.gpsStatus = 'Terjadi kesalahan GPS';
                            this.locationMessage = 'Koordinat GPS tidak valid. Coba ambil lokasi kembali.';

                            return;
                        }

                        this.coordinates = { latitude, longitude, accuracy };
                        this.gpsStatus = accuracy > this.maximumGpsAccuracyMeters
                            ? 'Akurasi GPS tidak memadai'
                            : 'Lokasi berhasil didapatkan';
                        this.locationMessage = accuracy > this.maximumGpsAccuracyMeters
                            ? `Akurasi lebih dari ${this.maximumGpsAccuracyMeters} meter. Ambil lokasi ulang.`
                            : 'Lokasi siap divalidasi.';
                    },
                    (error) => {
                        if (!this.isCurrentCapture(generation)) {
                            return;
                        }

                        this.coordinates = null;
                        this.gpsStatus = error?.code === 1
                            ? 'Izin lokasi ditolak'
                            : error?.code === 2
                                ? 'GPS tidak tersedia'
                                : 'Terjadi kesalahan GPS';
                        this.locationMessage = error?.code === 1
                            ? 'Ubah izin lokasi untuk situs ini di pengaturan browser, lalu coba lagi.'
                            : error?.code === 3
                                ? 'Pengambilan lokasi timeout. Tekan tombol ambil lokasi ulang untuk mencoba kembali.'
                                : 'Aktifkan layanan lokasi dan coba ambil lokasi kembali.';
                    },
                    { enableHighAccuracy: true, timeout: 10_000, maximumAge: 0 },
                );
            } catch {
                if (this.isCurrentCapture(generation)) {
                    this.coordinates = null;
                    this.gpsStatus = 'Terjadi kesalahan GPS';
                    this.locationMessage = 'Lokasi tidak tersedia. Periksa pengaturan browser dan coba lagi.';
                }
            }
        },

        takePhoto() {
            const video = this.$refs?.video;
            const canvas = this.$refs?.canvas;

            if (!video?.videoWidth || !canvas) {
                this.cameraError = 'Kamera belum siap.';

                return;
            }

            const context = canvas.getContext('2d');
            if (!context) {
                this.cameraError = 'Foto tidak dapat diproses oleh browser.';

                return;
            }

            const generation = captureGeneration;
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0);

            try {
                canvas.toBlob((blob) => {
                    if (!this.isCurrentCapture(generation)) {
                        return;
                    }

                    if (!blob) {
                        this.cameraError = 'Foto gagal dibuat. Silakan ambil ulang.';

                        return;
                    }

                    if (!createObjectURL) {
                        this.cameraError = 'Pratinjau foto tidak didukung browser.';

                        return;
                    }

                    this.retake();
                    this.photoBlob = blob;
                    this.photoPreview = createObjectURL(blob);
                    this.cameraError = '';
                }, 'image/jpeg', 0.88);
            } catch {
                this.cameraError = 'Foto gagal dibuat. Silakan ambil ulang.';
            }
        },

        retake() {
            if (this.photoPreview && revokeObjectURL) {
                revokeObjectURL(this.photoPreview);
            }

            this.photoPreview = null;
            this.photoBlob = null;
        },

        closeCapture() {
            captureGeneration++;
            this.captureOpen = false;
            this.stopStream();
            this.retake();
            this.coordinates = null;
            this.gpsStatus = 'GPS belum diaktifkan';
            this.locationMessage = 'Lokasi belum diambil.';
        },

        stopStream() {
            const stream = this.stream;
            this.stream = null;

            if (stream) {
                stopTracks(stream);
            }

            if (this.$refs?.video) {
                this.$refs.video.srcObject = null;
            }
        },

        refreshStatus() {
            page?.location?.reload();
        },

        dismissMotivation() {
            this.motivationOpen = false;
            setTimer(() => page?.location?.reload(), 180);
        },

        async submit() {
            if (
                this.submitting
                || this.submissionUnknown
                || !this.captureOpen
                || !this.photoBlob
                || !this.locationAllowed
            ) {
                return;
            }

            const csrfToken = document?.querySelector('meta[name="csrf-token"]')?.content;
            if (!csrfToken) {
                this.submitError = 'Sesi tidak valid. Muat ulang halaman sebelum mencoba lagi.';

                return;
            }

            if (!fetchRequest || !FormDataConstructor || !AbortControllerConstructor) {
                this.submitError = 'Browser tidak mendukung pengiriman presensi.';

                return;
            }

            this.submitting = true;
            this.submitError = '';
            let requestTimedOut = false;
            const controller = new AbortControllerConstructor();
            const timeoutId = setTimer(() => {
                requestTimedOut = true;
                controller.abort();
            }, submissionTimeout);

            try {
                const form = new FormDataConstructor();
                form.append('latitude', this.coordinates.latitude);
                form.append('longitude', this.coordinates.longitude);
                form.append('gps_accuracy', this.coordinates.accuracy);
                form.append('photo', this.photoBlob, 'attendance.jpg');

                const response = await fetchRequest(this.action === 'checkIn' ? checkInUrl : checkOutUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        Accept: 'application/json',
                    },
                    body: form,
                    signal: controller.signal,
                });

                let body;
                try {
                    body = await response.json();
                } catch {
                    this.submissionUnknown = true;
                    this.submitError = 'Respons server tidak dapat dibaca. Periksa status presensi sebelum mencoba lagi.';

                    return;
                }

                if (!response.ok) {
                    const fieldErrors = body?.errors && typeof body.errors === 'object'
                        ? Object.values(body.errors).flat().filter((message) => typeof message === 'string')
                        : [];
                    this.submissionUnknown = response.status >= 500;
                    this.submitError = fieldErrors.length
                        ? fieldErrors.join(' ')
                        : body?.message || 'Presensi gagal dikirim.';

                    return;
                }

                if (
                    typeof body?.data !== 'object'
                    || body.data === null
                    || !validMotivationPayload(body.motivation, this.action)
                ) {
                    this.submissionUnknown = true;
                    this.submitError = 'Presensi terkirim, tetapi konfirmasi tidak lengkap. Periksa status presensi sebelum mencoba lagi.';

                    return;
                }

                this.motivation = body.motivation;
                this.motivationOpen = true;
                this.closeCapture();
                setTimer(() => this.$refs?.motivationButton?.focus(), 0);
            } catch {
                this.submissionUnknown = true;
                this.submitError = requestTimedOut
                    ? 'Waktu tunggu habis. Periksa status presensi sebelum mencoba lagi.'
                    : 'Koneksi terputus. Periksa status presensi sebelum mencoba lagi.';
            } finally {
                clearTimer(timeoutId);

                this.submitting = false;
            }
        },
    };
}
