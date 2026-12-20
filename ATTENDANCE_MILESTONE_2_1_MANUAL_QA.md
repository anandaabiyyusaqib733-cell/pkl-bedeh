# PKL BEDEH Attendance Milestone 2.1 - Manual QA Checklist

## Test preparation

- Use a staging/test environment and designated student accounts; do not replay requests against real production attendance.
- Open the site on the phone over HTTPS. Camera and geolocation APIs generally require a secure context; `localhost` is a browser exception but a phone accessing a computer by its LAN IP is not `localhost`.
- Enable the phone camera and location services for positive-path tests. Use a second student account for history isolation.
- Record the device, OS, browser/version, test date/time, and network used alongside this checklist.
- Do not change GPS radius/accuracy thresholds, attendance schedules, or lateness policy during testing.
- The Attendance migration was applied to the current environment in the preceding task. Confirm `attendance_records` exists; do not run migrations as part of this checklist.

For each scenario, fill **Actual result** and select exactly one **Status** after testing.

## Camera

### CAM-01 - Camera opens
- **Initial condition:** Logged in as an active student on HTTPS; camera permission has not been denied; no other app is using the camera.
- **Steps:** Open `/student/attendance`; tap Check-in or Check-out; allow camera access.
- **Expected:** Capture panel opens and the live camera preview appears. No request is submitted.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### CAM-02 - Camera permission denied
- **Initial condition:** Camera permission for this site is set to Ask or Deny.
- **Steps:** Open capture and deny the browser permission prompt.
- **Expected:** The page remains usable, shows a camera error, and does not submit attendance without a captured photo.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### CAM-03 - Camera unavailable
- **Initial condition:** Use a test device/browser profile with no available camera, or disable camera access at OS level.
- **Steps:** Open the capture panel.
- **Expected:** No unhandled browser error; a camera failure is shown; attendance cannot be submitted without a photo.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### CAM-04 - Preview and retake
- **Initial condition:** Camera permission is granted and preview is active.
- **Steps:** Tap Ambil foto; inspect the still preview; tap Ambil ulang; capture a second image.
- **Expected:** A captured image replaces the live preview; retake clears the old image and allows a new capture without accumulating stale previews.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### CAM-05 - Camera stops when capture is closed
- **Initial condition:** Camera is active and the live preview is visible.
- **Steps:** Note the camera-use indicator; tap Tutup; wait a few seconds.
- **Expected:** The camera-use indicator turns off and no live stream remains active.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### CAM-06 - Camera busy or browser API unsupported
- **Initial condition:** Use a browser without `navigator.mediaDevices.getUserMedia`, or make the camera busy in another app.
- **Steps:** Open capture.
- **Expected:** The page does not crash, no attendance request is sent, and a clear camera failure is visible.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### CAM-07 - Close while permission request is pending
- **Initial condition:** Camera permission is Ask; keep the browser permission prompt pending.
- **Steps:** Start opening capture; close the capture panel before answering the prompt; then grant permission.
- **Expected:** The camera stays off after the panel has closed.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

## GPS

### GPS-01 - Location succeeds
- **Initial condition:** HTTPS; phone location services and browser permission enabled.
- **Steps:** Open capture and wait for location resolution.
- **Expected:** Latitude, longitude, and accuracy are displayed and correspond to the device's reported location. No new radius or accuracy threshold is assumed.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### GPS-02 - Location permission denied
- **Initial condition:** Site location permission is set to Ask or Deny.
- **Steps:** Open capture and deny location permission.
- **Expected:** A permission-denied message is shown; submission is unavailable without current coordinates.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### GPS-03 - Location timeout
- **Initial condition:** Use a test environment/device that cannot resolve location before the configured timeout.
- **Steps:** Open capture and wait at least the configured 10-second timeout.
- **Expected:** A timeout message is shown; submission is unavailable without resolved coordinates.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### GPS-04 - Invalid coordinates rejected
- **Initial condition:** A test account and authenticated request are available; do not use a real attendance submission.
- **Steps:** In a controlled test request, submit latitude outside -90..90, longitude outside -180..180, or negative accuracy.
- **Expected:** The server rejects the request with a validation error and creates or changes no attendance record.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### GPS-05 - Client cannot assert a validated location
- **Initial condition:** A test account and authenticated request are available; use a controlled test record.
- **Steps:** Change the submitted `location_status` from `pending` to `valid` in the request.
- **Expected:** The server ignores or rejects the client-asserted status; only a server-side validation process can mark location as valid.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

## Attendance submission and photos

### ATT-01 - Check-in succeeds
- **Initial condition:** Student has an active placement today and no check-in record for today's Asia/Jakarta date.
- **Steps:** Open capture; allow camera and location; take a photo; submit Check-in once.
- **Expected:** Success response; page reloads; one daily record appears with check-in time, coordinates, accuracy, and the uploaded photo path.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-02 - Duplicate check-in is rejected
- **Initial condition:** Student already has a check-in record today.
- **Steps:** In a controlled staging/test account, replay the identical check-in request once using browser developer tools or an approved test client. Do not enable automatic retries.
- **Expected:** The duplicate is rejected; the daily unique record remains one and is not overwritten.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-03 - Check-out succeeds
- **Initial condition:** Student has checked in today and has not checked out.
- **Steps:** Open Check-out capture; take a photo and resolve location; submit once.
- **Expected:** The same daily record receives check-out time, coordinates, accuracy, and photo path; status becomes complete after reload.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-04 - Check-out without check-in is rejected
- **Initial condition:** Student has no attendance record today.
- **Steps:** Submit a controlled authenticated check-out request with valid coordinate fields.
- **Expected:** Server rejects it with the check-in-required response; no attendance record is created.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-05 - Photo larger than 5 MB is rejected server-side
- **Initial condition:** Use a staging/test account and a multipart request tool.
- **Steps:** Submit a valid-looking image whose payload exceeds 5 MB as the `photo` field.
- **Expected:** Server returns a validation error and creates no attendance record or stored photo.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-06 - Invalid photo format is rejected server-side
- **Initial condition:** Use a staging/test account and a multipart request tool.
- **Steps:** Submit a non-image or unsupported image format in the `photo` field.
- **Expected:** Server returns a validation error; invalid content is not stored and attendance is not created.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-07 - History is isolated to the signed-in student
- **Initial condition:** Two student accounts have distinct attendance records.
- **Steps:** Sign in as Student A and inspect the attendance history; then sign in as Student B and inspect it.
- **Expected:** Each account sees only its own records, dates, and times.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-08 - Network disconnect during submission
- **Initial condition:** Student has not yet completed the current action; camera and location are ready.
- **Steps:** Submit once, then disconnect the network while the request is in flight. Restore connectivity and inspect the page and server-side record before attempting another submission.
- **Expected:** An error is shown and no automatic retry occurs. After refresh, UI state matches the authoritative server record, whether the original request committed or not.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL

### ATT-09 - Repeated submission does not duplicate attendance
- **Initial condition:** A test account has no record for the current date.
- **Steps:** On staging, send two identical check-in requests close together (or rapidly double-tap once); inspect the server record count.
- **Expected:** At most one daily record exists; the second request is rejected or safely treated as duplicate. No automatic retry is triggered.
- **Actual result:**
- **Status:** [ ] PASS [ ] FAIL
