(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const scanners = new Map();

    class Scanner {
        constructor(root) {
            this.root = root;
            this.video = root.querySelector('video');
            this.canvas = root.querySelector('canvas');
            this.status = root.parentElement.querySelector('[data-status]');
            this.meter = root.parentElement.querySelector('[data-meter]');
            this.stream = null;
        }

        async start() {
            if (!navigator.mediaDevices?.getUserMedia) {
                throw new Error('Kamera membutuhkan browser modern dan halaman localhost/HTTPS.');
            }

            this.stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    facingMode: 'user',
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                },
                audio: false,
            });

            this.video.srcObject = this.stream;
            await this.video.play();
            this.video.classList.add('ready');
            this.setStatus('Kamera aktif. Posisikan wajah di dalam frame.');
        }

        stop() {
            this.stream?.getTracks().forEach(track => track.stop());
            this.stream = null;
        }

        setStatus(message, progress = null, state = '') {
            if (this.status) {
                this.status.textContent = message;
                this.status.classList.remove('is-error', 'is-success', 'is-scanning');

                if (state) {
                    this.status.classList.add(`is-${state}`);
                }
            }

            this.root.classList.remove('is-error', 'is-success', 'is-scanning');

            if (state) {
                this.root.classList.add(`is-${state}`);
            }

            if (progress !== null && this.meter) {
                this.meter.style.width = `${progress}%`;
            }
        }

        async capture() {
            if (!this.stream || this.video.readyState < 2) {
                throw new Error('Kamera belum siap.');
            }

            this.canvas.width = this.video.videoWidth || 640;
            this.canvas.height = this.video.videoHeight || 480;

            const context = this.canvas.getContext('2d');
            // Keep the submitted frame aligned with the mirrored preview.
            context.save();
            context.translate(this.canvas.width, 0);
            context.scale(-1, 1);
            context.drawImage(this.video, 0, 0, this.canvas.width, this.canvas.height);
            context.restore();

            return new Promise(resolve => this.canvas.toBlob(resolve, 'image/jpeg', 0.86));
        }

        async captureSequence(count = 8, interval = 220) {
            const frames = [];

            for (let index = 0; index < count; index += 1) {
                if (index > 0) {
                    await new Promise(resolve => setTimeout(resolve, interval));
                }

                frames.push(await this.capture());
            }

            return frames;
        }
    }

    function resultBoxFor(form) {
        return form.parentElement.querySelector('[data-result]');
    }

    function renderResult(form, { state, details }) {
        const result = resultBoxFor(form);

        if (!result) {
            return;
        }

        result.replaceChildren();

        const label = document.createElement('span');
        label.className = 'eyebrow';
        label.textContent = 'Result';

        const resultState = document.createElement('strong');
        resultState.textContent = state;

        const resultDetails = document.createElement('small');
        resultDetails.textContent = details;

        result.append(label, resultState, resultDetails);
    }

    async function submitScan(scanner, form) {
        const blobs = await scanner.captureSequence();
        const data = new FormData(form);

        blobs.forEach((blob, index) => {
            data.append('images[]', blob, `camera-${index}.jpg`);
        });

        const response = await fetch(form.action, {
            method: 'POST',
            body: data,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            const validationMessage = Object.values(payload.errors || {}).flat()[0];
            throw new Error(payload.message || validationMessage || 'Proses biometric gagal.');
        }

        return payload;
    }

    function initialiseScanner(scanner, id) {
        scanner.start().catch(error => {
            const message = error.name === 'NotAllowedError'
                ? 'Izin kamera ditolak.'
                : 'Kamera tidak dapat diakses.';

            scanner.setStatus(message, 0, 'error');
        });

        const form = document.querySelector(`[data-face-form][data-scanner-id="${id}"]`);

        if (!form) {
            return;
        }

        const button = form.querySelector('[data-submit]');
        const autoScan = scanner.root.dataset.autoScan === 'true';
        let busy = false;

        const submit = async () => {
            if (busy) {
                return;
            }

            busy = true;

            if (button) {
                button.disabled = true;
            }

            scanner.setStatus('Kedipkan mata sekali saat scan...', 40, 'scanning');

            try {
                const payload = await submitScan(scanner, form);
                const similarity = payload.similarity === undefined
                    ? null
                    : Number(payload.similarity).toFixed(3);

                scanner.setStatus(
                    `${payload.message || 'Berhasil.'}${similarity === null ? '' : ` Similarity: ${similarity}`}`,
                    100,
                    'success',
                );

                renderResult(form, {
                    state: payload.recognized ? 'PASS · Recognized' : 'FAIL · Not recognized',
                    details: `Similarity ${similarity ?? '—'} · ${payload.response_time_ms || '—'} ms`,
                });

                if (payload.redirect) {
                    window.location.href = payload.redirect;
                }
            } catch (error) {
                scanner.setStatus(error.message, 15, 'error');
                renderResult(form, { state: 'ERROR', details: error.message });
            } finally {
                busy = false;

                if (button) {
                    button.disabled = false;
                }
            }
        };

        form.addEventListener('submit', event => {
            event.preventDefault();
            submit();
        });

        if (autoScan) {
            setInterval(submit, 2200);
        }
    }

    document.querySelectorAll('[data-scanner]').forEach(root => {
        scanners.set(root.dataset.scanner, new Scanner(root));
    });

    scanners.forEach(initialiseScanner);
})();
