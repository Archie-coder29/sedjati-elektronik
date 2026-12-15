{
    const form = document.getElementById('scan-upload');
    const openCamera = document.getElementById('scan-camera-open');
    const openLabel = document.getElementById('scan-camera-label');
    const closeCamera = document.getElementById('scan-camera-close');
    const takePhoto = document.getElementById('scan-camera-take');
    const nativeCamera = document.getElementById('scan-native-camera');
    const openNative = document.getElementById('scan-native-open');
    const filePicker = document.getElementById('scan-file');
    const cameraPanel = document.getElementById('scan-camera-panel');
    const video = document.getElementById('scan-camera-video');
    const noteFrame = document.getElementById('scan-note-frame');
    const preview = document.getElementById('scan-photo-preview');
    const selection = document.getElementById('scan-selection');
    const fileName = document.getElementById('scan-file-name');
    const fileSize = document.getElementById('scan-file-size');
    const removeFile = document.getElementById('scan-remove-file');
    const status = document.getElementById('scan-upload-status');
    const submit = document.getElementById('scan-upload-submit');
    const manualSubmit = document.getElementById('scan-manual-submit');
    const draftSubmit = document.querySelector('#rincian-nota button[type="submit"]');
    const methods = form.querySelector('.receipt-methods');
    const geminiReady = !submit.disabled;
    const uploadUrl = form.getAttribute('action');
    const canReadInPlace = form.hasAttribute('data-scan-in-place')
        && typeof fetch === 'function' && typeof AbortController === 'function';
    const autoScan = canReadInPlace && typeof form.requestSubmit === 'function';
    const supportedImages = ['image/jpeg', 'image/png', 'image/webp'];
    const fileTypes = { jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png', webp: 'image/webp', pdf: 'application/pdf' };
    const maxBytes = 5 * 1024 * 1024;
    let cameraStream = null;
    let cameraRequest = 0;
    let previewUrl = '';
    let reading = false;

    function stopCamera() {
        cameraRequest += 1;
        if (cameraStream) {
            cameraStream.getTracks().forEach(track => track.stop());
            cameraStream = null;
        }
        video.srcObject = null;
        cameraPanel.hidden = true;
        takePhoto.disabled = true;
        openCamera.disabled = false;
    }

    function clearPreview() {
        selection.hidden = true;
        preview.hidden = true;
        preview.removeAttribute('src');
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = '';
    }

    function showSelection(input, takenWithCamera = false) {
        stopCamera();
        clearPreview();
        const file = input.files[0];
        if (file) {
            const otherInput = input === filePicker ? nativeCamera : filePicker;
            otherInput.value = '';
        }
        filePicker.required = !nativeCamera.files.length;
        openLabel.textContent = takenWithCamera ? 'Foto Ulang' : 'Buka Kamera';
        submit.disabled = true;
        if (!file) {
            status.textContent = '';
            return;
        }
        selection.hidden = false;
        fileName.textContent = takenWithCamera ? 'Foto nota' : file.name;
        fileSize.textContent = Math.ceil(file.size / 1024).toLocaleString('id-ID') + ' KB';
        const extension = file.name.split('.').pop().toLowerCase();
        const type = !file.type || file.type === 'application/octet-stream' ? fileTypes[extension] : file.type;
        if (!supportedImages.includes(type) && type !== 'application/pdf') {
            status.textContent = 'Gunakan foto JPG, PNG, WebP, atau PDF. Untuk foto HEIC, pilih format JPG di kamera.';
            return;
        }
        if (file.size === 0 || file.size > maxBytes) {
            status.textContent = 'Ukuran file harus antara 1 byte dan 5 MB.';
            return;
        }
        if (supportedImages.includes(type)) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            preview.hidden = false;
        }
        status.textContent = '';
        submit.disabled = !geminiReady;
    }

    function scanSelection(input, takenWithCamera = false) {
        if (reading) return;
        showSelection(input, takenWithCamera);
        if (autoScan && !submit.disabled) form.requestSubmit(submit);
    }

    function setReading(active) {
        reading = active;
        methods.inert = active;
        openNative.disabled = active;
        removeFile.disabled = active;
        if (manualSubmit) manualSubmit.disabled = active;
        if (draftSubmit) draftSubmit.disabled = active;
        submit.disabled = active;
    }

    async function readSelection(data) {
        stopCamera();
        setReading(true);
        status.textContent = 'Sedang membaca isi nota dan mengisi kolom…';
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 55000);
        try {
            const response = await fetch(uploadUrl, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: data,
                signal: controller.signal,
            });
            const json = response.headers.get('Content-Type')?.includes('application/json') ? await response.json() : null;
            if (response.ok && json?.ok === true) {
                const resultUrl = new URL(uploadUrl, window.location.href);
                resultUrl.searchParams.set('hasil', Date.now().toString());
                resultUrl.hash = 'rincian-nota';
                window.location.assign(resultUrl);
                return;
            }
            if (response.status === 401 || response.status === 403) {
                status.textContent = 'Sesi atau izin scan perlu diperbarui. Muat ulang halaman dan masuk lagi jika diminta.';
            } else if (response.status === 413) {
                status.textContent = 'Hosting menolak ukuran file ini. Pilih foto yang lebih kecil.';
            } else {
                status.textContent = json?.message || 'Hosting belum menyelesaikan pembacaan. Coba scan lagi.';
            }
        } catch (error) {
            status.textContent = error.name === 'AbortError'
                ? 'Waktu pembacaan habis. Coba scan lagi.'
                : 'Koneksi terputus saat membaca nota. Coba scan lagi.';
        } finally {
            window.clearTimeout(timeout);
        }
        setReading(false);
        submit.textContent = 'Coba Scan Lagi';
        submit.hidden = false;
    }

    async function startCamera() {
        if (!navigator.mediaDevices?.getUserMedia || typeof DataTransfer !== 'function') {
            nativeCamera.click();
            return;
        }
        const request = ++cameraRequest;
        openCamera.disabled = true;
        openNative.hidden = true;
        cameraPanel.hidden = false;
        status.textContent = 'Izinkan akses kamera untuk memfoto nota.';
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: {
                    facingMode: { ideal: 'environment' },
                    width: { ideal: 2560 },
                    height: { ideal: 1920 },
                },
            });
            if (request !== cameraRequest) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }
            cameraStream = stream;
            video.srcObject = stream;
            await video.play();
            if (request !== cameraRequest) return;
            takePhoto.disabled = false;
            status.textContent = 'Masukkan keempat sudut nota ke dalam kotak.';
        } catch (error) {
            if (request !== cameraRequest) return;
            stopCamera();
            openNative.hidden = false;
            const permissionDenied = error.name === 'NotAllowedError' || error.name === 'SecurityError';
            status.textContent = permissionDenied
                ? 'Izinkan kamera di pengaturan situs browser, lalu buka kembali. Kamu juga bisa memilih foto.'
                : 'Kamera belum bisa dibuka. Pilih kamera perangkat atau unggah foto yang sudah diambil.';
        }
    }

    function capturePhoto() {
        if (!cameraStream || !video.videoWidth || !video.videoHeight) return;
        const request = cameraRequest;
        const videoBounds = video.getBoundingClientRect();
        const frameBounds = noteFrame.getBoundingClientRect();
        const displayScale = Math.max(videoBounds.width / video.videoWidth, videoBounds.height / video.videoHeight);
        const videoLeft = videoBounds.left + (videoBounds.width - video.videoWidth * displayScale) / 2;
        const videoTop = videoBounds.top + (videoBounds.height - video.videoHeight * displayScale) / 2;
        const left = Math.max(0, Math.floor((frameBounds.left - videoLeft) / displayScale));
        const top = Math.max(0, Math.floor((frameBounds.top - videoTop) / displayScale));
        const width = Math.min(video.videoWidth - left, Math.ceil(frameBounds.width / displayScale));
        const height = Math.min(video.videoHeight - top, Math.ceil(frameBounds.height / displayScale));
        if (width <= 0 || height <= 0) return;
        const scale = Math.min(1, 2400 / Math.max(width, height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        const context = canvas.getContext('2d');
        if (!context) {
            status.textContent = 'Foto belum berhasil diambil. Gunakan pilihan unggah foto.';
            return;
        }
        context.drawImage(video, left, top, width, height, 0, 0, canvas.width, canvas.height);
        takePhoto.disabled = true;
        canvas.toBlob(blob => {
            if (request !== cameraRequest) return;
            if (!blob) {
                takePhoto.disabled = false;
                status.textContent = 'Foto belum berhasil diambil. Coba sekali lagi.';
                return;
            }
            try {
                const transfer = new DataTransfer();
                transfer.items.add(new File([blob], 'nota-kamera.jpg', { type: 'image/jpeg' }));
                filePicker.files = transfer.files;
                scanSelection(filePicker, true);
                if (!reading) openCamera.focus();
            } catch {
                stopCamera();
                openNative.hidden = false;
                status.textContent = 'Pilih Kamera Perangkat untuk memasukkan hasil foto.';
            }
        }, 'image/jpeg', 0.92);
    }

    openCamera.hidden = false;
    submit.hidden = autoScan;
    showSelection(nativeCamera.files.length ? nativeCamera : filePicker);
    openCamera.addEventListener('click', startCamera);
    openNative.addEventListener('click', () => nativeCamera.click());
    closeCamera.addEventListener('click', () => {
        stopCamera();
        status.textContent = 'Kamera ditutup.';
        openCamera.focus();
    });
    takePhoto.addEventListener('click', capturePhoto);
    filePicker.addEventListener('change', () => scanSelection(filePicker));
    nativeCamera.addEventListener('change', () => scanSelection(nativeCamera, true));
    removeFile.addEventListener('click', () => {
        nativeCamera.value = '';
        filePicker.value = '';
        showSelection(filePicker);
        filePicker.focus();
    });
    form.addEventListener('submit', event => {
        if (reading || submit.disabled) {
            event.preventDefault();
            return;
        }
        if (!canReadInPlace) return;
        event.preventDefault();
        readSelection(new FormData(form));
    });
    window.addEventListener('pagehide', () => {
        stopCamera();
        clearPreview();
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && !takePhoto.disabled) {
            stopCamera();
            status.textContent = 'Kamera ditutup saat halaman ditinggalkan.';
        }
    });
    window.addEventListener('pageshow', event => {
        if (!event.persisted) return;
        setReading(false);
        showSelection(nativeCamera.files.length ? nativeCamera : filePicker);
        submit.hidden = autoScan && submit.disabled;
    });
}
