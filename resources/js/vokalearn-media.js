/**
 * VokaLearn Client Media Utilities:
 * 1. Automatic client-side image compression for `[data-compress-image]` file inputs.
 * 2. Selfie camera capture + 64-dim grayscale face descriptor extraction.
 * 3. Live QR Code camera scanner using BarcodeDetector API.
 */

export async function compressImageFile(file, maxWidth = 1280, quality = 0.78) {
    if (!file || !file.type.startsWith('image/')) {
        return file;
    }

    const bitmap = await createImageBitmap(file);
    const ratio = Math.min(1, maxWidth / bitmap.width);
    const width = Math.max(1, Math.round(bitmap.width * ratio));
    const height = Math.max(1, Math.round(bitmap.height * ratio));

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(bitmap, 0, 0, width, height);
    bitmap.close();

    const preserveAlpha = file.type === 'image/png' || file.type === 'image/webp';
    const targetMime = preserveAlpha ? file.type : 'image/jpeg';
    const targetExt = targetMime === 'image/png' ? 'png' : (targetMime === 'image/webp' ? 'webp' : 'jpg');

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, targetMime, quality));
    if (!blob) {
        return file;
    }

    const baseName = file.name.replace(/\.[^.]+$/, '') || 'upload';
    return new File([blob], `${baseName}.${targetExt}`, { type: targetMime, lastModified: Date.now() });
}

export function extractFaceDescriptorFromCanvas(sourceCanvas) {
    const sample = document.createElement('canvas');
    sample.width = 8;
    sample.height = 8;
    const ctx = sample.getContext('2d');
    ctx.drawImage(sourceCanvas, 0, 0, 8, 8);
    const data = ctx.getImageData(0, 0, 8, 8).data;

    const vec = [];
    let norm = 0;
    for (let i = 0; i < data.length; i += 4) {
        const lum = (0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]) / 255;
        vec.push(lum);
        norm += lum * lum;
    }

    const denom = Math.sqrt(norm) || 1;
    return vec.map((v) => Number((v / denom).toFixed(4)));
}

function attachCompressionListeners() {
    document.querySelectorAll('input[type="file"][data-compress-image]').forEach((input) => {
        if (input.dataset.compressBound === '1') return;
        input.dataset.compressBound = '1';

        input.addEventListener('change', async () => {
            const file = input.files?.[0];
            if (!file || !file.type.startsWith('image/')) return;
            try {
                const compressed = await compressImageFile(file);
                const dt = new DataTransfer();
                dt.items.add(compressed);
                input.files = dt.files;
                input.dispatchEvent(new CustomEvent('voka:file-updated'));
            } catch {
                // Keep original file if browser blocks canvas/DataTransfer.
            }
        });
    });
}

window.VokaCamera = {
    stream: null,
    async start(videoId, statusId) {
        const video = document.getElementById(videoId);
        const status = document.getElementById(statusId);
        if (!video || !navigator.mediaDevices?.getUserMedia) {
            if (status) status.textContent = 'Kamera tidak tersedia pada browser ini.';
            window.dispatchEvent(new CustomEvent('voka:camera-error', { detail: { message: 'Kamera tidak tersedia.' } }));
            return false;
        }
        try {
            this.stop(videoId);
            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            video.srcObject = this.stream;
            video.classList.remove('hidden');
            if (status) status.textContent = 'Posisikan wajah di tengah bingkai, lalu ketuk Ambil Foto.';
            window.dispatchEvent(new CustomEvent('voka:camera-started'));
            return true;
        } catch {
            if (status) status.textContent = 'Izin kamera ditolak. Aktifkan izin kamera pada browser.';
            window.dispatchEvent(new CustomEvent('voka:camera-error', { detail: { message: 'Izin kamera ditolak.' } }));
            return false;
        }
    },
    async capture(videoId, fileInputId, previewId, descriptorInputId, statusId) {
        const video = document.getElementById(videoId);
        const fileInput = document.getElementById(fileInputId);
        const preview = document.getElementById(previewId);
        const descInput = document.getElementById(descriptorInputId);
        const status = document.getElementById(statusId);
        if (!video || !video.videoWidth) {
            if (status) status.textContent = 'Aktifkan kamera terlebih dahulu.';
            return false;
        }

        const canvas = document.createElement('canvas');
        const ratio = Math.min(1, 720 / video.videoWidth);
        canvas.width = Math.round(video.videoWidth * ratio);
        canvas.height = Math.round(video.videoHeight * ratio);
        canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

        const descriptor = extractFaceDescriptorFromCanvas(canvas);
        if (descInput) descInput.value = JSON.stringify(descriptor);

        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.8));
        if (blob && fileInput) {
            const file = new File([blob], `selfie-${Date.now()}.jpg`, { type: 'image/jpeg' });
            const dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
            fileInput.dispatchEvent(new CustomEvent('voka:file-updated'));
        }

        const dataUrl = canvas.toDataURL('image/jpeg', 0.8);
        if (preview) {
            preview.src = dataUrl;
            preview.classList.remove('hidden');
        }
        if (status) status.textContent = 'Selfie siap dikirim untuk presensi gerbang.';
        this.stop(videoId);
        window.dispatchEvent(new CustomEvent('voka:camera-captured', { detail: { previewUrl: dataUrl } }));
        return true;
    },
    stop(videoId) {
        if (this.stream) {
            this.stream.getTracks().forEach((t) => t.stop());
            this.stream = null;
        }
        if (videoId) {
            const video = document.getElementById(videoId);
            if (video) {
                video.srcObject = null;
                video.classList.add('hidden');
            }
        }
        window.dispatchEvent(new CustomEvent('voka:camera-stopped'));
    },
};

window.VokaQrScanner = {
    stream: null,
    timer: null,
    async start(videoId, inputId, statusId) {
        const video = document.getElementById(videoId);
        const input = document.getElementById(inputId);
        const status = document.getElementById(statusId);

        if (!('BarcodeDetector' in window)) {
            if (status) status.textContent = 'Browser tidak mendukung scan QR otomatis. Masukkan token secara manual.';
            window.dispatchEvent(new CustomEvent('voka:qr-error', { detail: { message: 'Scan QR otomatis tidak didukung browser ini.' } }));
            return false;
        }

        try {
            this.stop(videoId);
            this.stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
            video.srcObject = this.stream;
            video.classList.remove('hidden');
            if (status) status.textContent = 'Arahkan kamera ke QR Code sesi guru...';
            window.dispatchEvent(new CustomEvent('voka:qr-started'));

            const detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            this.timer = setInterval(async () => {
                if (!video.videoWidth) return;
                try {
                    const codes = await detector.detect(video);
                    if (codes.length > 0 && codes[0].rawValue) {
                        const val = codes[0].rawValue.trim().toUpperCase();
                        input.value = val;
                        if (status) status.textContent = `QR terdeteksi: ${val}`;
                        this.stop(videoId);
                        window.dispatchEvent(new CustomEvent('voka:qr-detected', { detail: { token: val } }));
                    }
                } catch {
                    // Ignore transient detection frames.
                }
            }, 400);
            return true;
        } catch {
            if (status) status.textContent = 'Kamera QR tidak dapat diakses. Ketik token manual.';
            window.dispatchEvent(new CustomEvent('voka:qr-error', { detail: { message: 'Kamera QR tidak dapat diakses.' } }));
            return false;
        }
    },
    stop(videoId) {
        if (this.timer) {
            clearInterval(this.timer);
            this.timer = null;
        }
        if (this.stream) {
            this.stream.getTracks().forEach((t) => t.stop());
            this.stream = null;
        }
        const video = document.getElementById(videoId);
        if (video) {
            video.srcObject = null;
            video.classList.add('hidden');
        }
        window.dispatchEvent(new CustomEvent('voka:qr-stopped'));
    },
};

function formatFileSize(bytes) {
    if (!bytes) return '';
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

function updateFilePickerDisplay(input) {
    const wrapper = input.closest('[data-voka-file-picker]');
    if (!wrapper) return;
    const label = wrapper.querySelector('[data-file-picker-label]');
    const meta = wrapper.querySelector('[data-file-picker-meta]');
    const emptyText = wrapper.dataset.emptyText || 'Belum ada berkas dipilih';
    const files = Array.from(input.files || []);
    const file = files[0];

    if (file) {
        if (label) {
            label.textContent = files.length > 1
                ? `${files.length} berkas dipilih (${file.name}, ...)`
                : file.name;
            label.classList.remove('text-slate-600');
            label.classList.add('text-[#0B2D5C]', 'font-bold');
        }
        if (meta) {
            const totalBytes = files.reduce((sum, item) => sum + (item.size || 0), 0);
            meta.textContent = formatFileSize(totalBytes);
        }
    } else {
        if (label) {
            label.textContent = emptyText;
            label.classList.add('text-slate-600');
            label.classList.remove('text-[#0B2D5C]', 'font-bold');
        }
        if (meta) {
            meta.textContent = '';
        }
    }
}

function attachFilePickerDelegation() {
    if (document.documentElement.dataset.vokaFilePickerBound === '1') return;
    document.documentElement.dataset.vokaFilePickerBound = '1';

    document.addEventListener('change', (e) => {
        const input = e.target;
        if (input instanceof HTMLInputElement && input.type === 'file' && input.closest('[data-voka-file-picker]')) {
            updateFilePickerDisplay(input);
        }
    });

    document.addEventListener('voka:file-updated', (e) => {
        const input = e.target;
        if (input instanceof HTMLInputElement && input.type === 'file' && input.closest('[data-voka-file-picker]')) {
            updateFilePickerDisplay(input);
        }
    }, true);
}

document.addEventListener('DOMContentLoaded', () => {
    attachCompressionListeners();
    attachFilePickerDelegation();
});
document.addEventListener('livewire:navigated', () => {
    attachCompressionListeners();
    attachFilePickerDelegation();
});
