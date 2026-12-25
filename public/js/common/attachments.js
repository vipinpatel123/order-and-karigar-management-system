window.JU = window.JU || {};

window.JU.attachments = (function () {
    const ALLOWED_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp'];
    const ALLOWED_AUDIO_EXT = ['mp3', 'wav', 'm4a', 'webm', 'ogg'];
    const activeStreams = new Set();

    function getMaxUploadBytes() {
        return Math.min(5 * 1024 * 1024, window.JU_ORDER_CONFIG?.maxUploadBytes || (5 * 1024 * 1024));
    }

    function getSupportedAudioMime() {
        if (typeof MediaRecorder === 'undefined' || typeof MediaRecorder.isTypeSupported !== 'function') {
            return { mime: 'audio/webm', ext: 'webm' };
        }
        const candidates = [
            { mime: 'audio/webm;codecs=opus', ext: 'webm' },
            { mime: 'audio/webm', ext: 'webm' },
            { mime: 'audio/mp4', ext: 'm4a' },
            { mime: 'audio/ogg;codecs=opus', ext: 'ogg' },
        ];
        for (const c of candidates) {
            if (MediaRecorder.isTypeSupported(c.mime)) {
                return c;
            }
        }
        return { mime: '', ext: 'webm' };
    }

    function stopAllActiveStreams() {
        activeStreams.forEach(function (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
        });
        activeStreams.clear();
    }

    document.addEventListener('DOMContentLoaded', function () {
        const orderModal = document.getElementById('orderFormModal');
        if (orderModal) {
            orderModal.addEventListener('hidden.bs.modal', stopAllActiveStreams);
        }
    });

    function openLightbox(src) {
        const img = document.getElementById('juLightboxImg');
        if (img) {
            img.src = src;
            img.style.transform = 'scale(1)';
            img.onclick = function () {
                img.style.transform = img.style.transform === 'scale(1.5)' ? 'scale(1)' : 'scale(1.5)';
            };
        }
        window.JU.modal?.show('juImageLightboxModal');
    }

    function updateBlockCount(block) {
        const badge = block.querySelector('.ju-attach-count');
        if (!badge) return;
        const imgCount = block.querySelectorAll('.ju-image-thumbs .ju-thumb-wrap').length;
        const voiceCount = block.querySelectorAll('.ju-voice-list .ju-voice-row').length;
        const existingCount = block.querySelectorAll('.ju-existing-attachments .ju-existing-att-chip').length;
        const total = imgCount + voiceCount + existingCount;
        badge.textContent = total + (total === 1 ? ' file' : ' files');
    }

    function syncFileInput(inputEl, filesArray) {
        if (!inputEl) return;
        const dt = new DataTransfer();
        filesArray.forEach(function (f) { dt.items.add(f); });
        inputEl.files = dt.files;
    }

    function bindItemAttachments(block) {
        if (!block || block.dataset.attachBound === '1') return;
        block.dataset.attachBound = '1';

        const imgInput = block.querySelector('.ju-item-images-input');
        const camInput = block.querySelector('.ju-item-camera-input');
        const voiceInput = block.querySelector('.ju-item-voices-input');
        const thumbsEl = block.querySelector('.ju-image-thumbs');
        const voiceListEl = block.querySelector('.ju-voice-list');
        const dropzones = block.querySelectorAll('.ju-dropzone');

        let imageFiles = [];
        let voiceFiles = [];

        function renderImageThumbs() {
            if (!thumbsEl) return;
            thumbsEl.innerHTML = '';
            imageFiles.forEach(function (file, idx) {
                const url = URL.createObjectURL(file);
                const wrap = document.createElement('div');
                wrap.className = 'ju-thumb-wrap';
                wrap.innerHTML =
                    '<img src="' + url + '" alt="Preview">' +
                    '<button type="button" class="ju-thumb-remove" title="Remove">&times;</button>';
                wrap.querySelector('img').addEventListener('click', function () { openLightbox(url); });
                wrap.querySelector('.ju-thumb-remove').addEventListener('click', function () {
                    URL.revokeObjectURL(url);
                    imageFiles.splice(idx, 1);
                    syncFileInput(imgInput, imageFiles);
                    renderImageThumbs();
                    updateBlockCount(block);
                });
                thumbsEl.appendChild(wrap);
            });
            updateBlockCount(block);
        }

        function addImageFiles(fileList) {
            const maxBytes = getMaxUploadBytes();
            Array.from(fileList || []).forEach(function (file) {
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (!ALLOWED_IMAGE_EXT.includes(ext)) {
                    window.JU.notify?.error('Only JPG, JPEG, PNG and WEBP images are allowed.');
                    return;
                }
                if (file.size > maxBytes) {
                    const maxMb = (maxBytes / (1024 * 1024)).toFixed(1);
                    window.JU.notify?.error(file.name + ' exceeds ' + maxMb + ' MB server upload limit.');
                    return;
                }
                imageFiles.push(file);
            });
            syncFileInput(imgInput, imageFiles);
            renderImageThumbs();
        }

        function renderVoiceList() {
            if (!voiceListEl) return;
            voiceListEl.innerHTML = '';
            voiceFiles.forEach(function (file, idx) {
                const url = URL.createObjectURL(file);
                const row = document.createElement('div');
                row.className = 'ju-voice-row d-flex align-items-center justify-content-between gap-2 bg-white border rounded px-2 py-1';
                row.innerHTML =
                    '<audio controls src="' + url + '" style="height: 28px; max-width: 190px;"></audio>' +
                    '<span class="small text-truncate flex-grow-1" style="max-width: 90px;"></span>' +
                    '<button type="button" class="btn btn-sm btn-link text-danger p-0 ju-voice-del">&times;</button>';
                row.querySelector('span').textContent = file.name;
                row.querySelector('.ju-voice-del').addEventListener('click', function () {
                    URL.revokeObjectURL(url);
                    voiceFiles.splice(idx, 1);
                    syncFileInput(voiceInput, voiceFiles);
                    renderVoiceList();
                    updateBlockCount(block);
                });
                voiceListEl.appendChild(row);
            });
            updateBlockCount(block);
        }

        if (imgInput) {
            imgInput.addEventListener('change', function () {
                addImageFiles(imgInput.files);
            });
        }

        if (camInput) {
            camInput.addEventListener('change', function () {
                addImageFiles(camInput.files);
                camInput.value = '';
            });
        }

        if (voiceInput) {
            voiceInput.addEventListener('change', function () {
                Array.from(voiceInput.files || []).forEach(function (f) {
                    const ext = (f.name.split('.').pop() || '').toLowerCase();
                    if (!ALLOWED_AUDIO_EXT.includes(ext)) {
                        window.JU.notify?.error('Only MP3, WAV, M4A, WEBM and OGG audio files are allowed.');
                        return;
                    }
                    voiceFiles.push(f);
                });
                syncFileInput(voiceInput, voiceFiles);
                renderVoiceList();
            });
        }

        if (dropzones[0]) {
            dropzones[0].addEventListener('dragover', function (e) {
                e.preventDefault();
                dropzones[0].classList.add('dragover');
            });
            dropzones[0].addEventListener('dragleave', function () {
                dropzones[0].classList.remove('dragover');
            });
            dropzones[0].addEventListener('drop', function (e) {
                e.preventDefault();
                dropzones[0].classList.remove('dragover');
                addImageFiles(e.dataTransfer?.files);
            });
        }

        const startBtn = block.querySelector('.ju-rec-start-btn');
        const stopBtn = block.querySelector('.ju-rec-stop-btn');
        const timerEl = block.querySelector('.ju-rec-timer');
        const statusEl = block.querySelector('.ju-rec-status');
        let recorder = null;
        let recChunks = [];
        let recTimer = null;
        let recSeconds = 0;

        if (startBtn && stopBtn) {
            startBtn.addEventListener('click', async function () {
                if (!window.isSecureContext && location.hostname !== 'localhost' && location.hostname !== '127.0.0.1') {
                    window.JU.notify?.error('Microphone recording requires HTTPS or localhost.');
                    return;
                }
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
                    if (statusEl) statusEl.textContent = 'Microphone recording is not supported in this browser.';
                    window.JU.notify?.error('Microphone recording is not supported in this browser.');
                    return;
                }
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    activeStreams.add(stream);
                    recChunks = [];
                    recSeconds = 0;
                    const fmt = getSupportedAudioMime();
                    recorder = fmt.mime ? new MediaRecorder(stream, { mimeType: fmt.mime }) : new MediaRecorder(stream);
                    recorder.ondataavailable = function (ev) {
                        if (ev.data && ev.data.size > 0) recChunks.push(ev.data);
                    };
                    recorder.onstop = function () {
                        stream.getTracks().forEach(function (t) { t.stop(); });
                        activeStreams.delete(stream);
                        clearInterval(recTimer);
                        const mimeType = fmt.mime || 'audio/webm';
                        const blob = new Blob(recChunks, { type: mimeType });
                        const file = new File([blob], 'voice-' + Date.now() + '.' + fmt.ext, { type: mimeType });
                        voiceFiles.push(file);
                        syncFileInput(voiceInput, voiceFiles);
                        renderVoiceList();
                        if (statusEl) statusEl.textContent = 'Recording saved (' + recSeconds + 's)';
                    };
                    recorder.start();
                    startBtn.classList.add('d-none');
                    stopBtn.classList.remove('d-none');
                    if (statusEl) statusEl.textContent = 'Recording...';
                    recTimer = setInterval(function () {
                        recSeconds++;
                        const mm = String(Math.floor(recSeconds / 60)).padStart(2, '0');
                        const ss = String(recSeconds % 60).padStart(2, '0');
                        if (timerEl) timerEl.textContent = mm + ':' + ss;
                    }, 1000);
                } catch (err) {
                    if (statusEl) statusEl.textContent = 'Microphone permission denied or unavailable.';
                    window.JU.notify?.error('Microphone permission denied.');
                }
            });

            stopBtn.addEventListener('click', function () {
                if (recorder && recorder.state !== 'inactive') {
                    recorder.stop();
                }
                stopBtn.classList.add('d-none');
                startBtn.classList.remove('d-none');
            });
        }

        block._resetAttachments = function () {
            imageFiles = [];
            voiceFiles = [];
            if (imgInput) imgInput.value = '';
            if (voiceInput) voiceInput.value = '';
            if (thumbsEl) thumbsEl.innerHTML = '';
            if (voiceListEl) voiceListEl.innerHTML = '';
            const existingEl = block.querySelector('.ju-existing-attachments');
            if (existingEl) existingEl.innerHTML = '';
            if (statusEl) statusEl.textContent = '';
            updateBlockCount(block);
        };
    }

    function renderExistingForEdit(block, attachments, formEl) {
        const existingEl = block.querySelector('.ju-existing-attachments');
        if (!existingEl) return;
        existingEl.innerHTML = '';

        (attachments || []).forEach(function (att) {
            const chip = document.createElement('div');
            chip.className = 'ju-existing-att-chip d-inline-flex align-items-center gap-2 border rounded px-2 py-1 bg-light small';
            if (att.type === 'image') {
                chip.innerHTML = '<img src="' + att.url + '" style="width:28px;height:28px;object-fit:cover;border-radius:4px;cursor:zoom-in;">' +
                    '<span>Image</span><button type="button" class="btn btn-sm btn-link text-danger p-0">&times;</button>';
                chip.querySelector('img').addEventListener('click', function () { openLightbox(att.url); });
            } else {
                chip.innerHTML = '<audio controls src="' + att.url + '" style="height:24px;max-width:150px;"></audio>' +
                    '<button type="button" class="btn btn-sm btn-link text-danger p-0">&times;</button>';
            }
            chip.querySelector('button').addEventListener('click', function () {
                if (formEl) {
                    const hidden = document.createElement('input');
                    hidden.type = 'hidden';
                    hidden.name = 'removed_attachment_ids[]';
                    hidden.value = att.id;
                    formEl.appendChild(hidden);
                }
                chip.remove();
                updateBlockCount(block);
            });
            existingEl.appendChild(chip);
        });
        updateBlockCount(block);
    }

    return {
        bindItemAttachments: bindItemAttachments,
        renderExistingForEdit: renderExistingForEdit,
        openLightbox: openLightbox,
        stopAllActiveStreams: stopAllActiveStreams,
    };
})();
