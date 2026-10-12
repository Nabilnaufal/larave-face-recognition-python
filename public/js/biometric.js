import {
    FaceDetector as MediaPipeFaceDetector,
    FilesetResolver,
} from '@mediapipe/tasks-vision';

const MEDIAPIPE_WASM_URL = 'https://cdn.jsdelivr.net/npm/@mediapipe/tasks-vision@1.1.0/wasm';
const MEDIAPIPE_MODEL_URL = 'https://storage.googleapis.com/mediapipe-models/face_detector/blaze_face_short_range/float16/1/blaze_face_short_range.tflite';
let mediaPipeDetectorPromise;

function getMediaPipeDetector() {
    if (!mediaPipeDetectorPromise) {
        mediaPipeDetectorPromise = FilesetResolver.forVisionTasks(MEDIAPIPE_WASM_URL)
            .then(async vision => {
                const options = {
                    baseOptions: {
                        modelAssetPath: MEDIAPIPE_MODEL_URL,
                        delegate: 'GPU',
                    },
                    runningMode: 'VIDEO',
                    minDetectionConfidence: 0.55,
                };

                try {
                    return await MediaPipeFaceDetector.createFromOptions(vision, options);
                } catch {
                    return MediaPipeFaceDetector.createFromOptions(vision, {
                        ...options,
                        baseOptions: {
                            ...options.baseOptions,
                            delegate: 'CPU',
                        },
                    });
                }
            })
            .catch(error => {
                mediaPipeDetectorPromise = null;
                throw error;
            });
    }

    return mediaPipeDetectorPromise;
}

(() => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    const LIVENESS_FRAME_COUNT = 20;
    const LIVENESS_FRAME_INTERVAL = 80;
    const scanners = new Map();

    class Scanner {
        constructor(root) {
            this.root = root;
            this.video = root.querySelector('video');
            this.canvas = root.querySelector('canvas');
            this.status = root.parentElement.querySelector('[data-status]');
            this.meter = root.parentElement.querySelector('[data-meter]');
            this.stream = null;
            this.nativeFaceDetector = typeof window.FaceDetector === 'function'
                ? new window.FaceDetector({ fastMode: true, maxDetectedFaces: 1 })
                : null;
            this.faceDetector = null;
            this.trackingTimer = null;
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
            this.startFaceTracking();
            this.setStatus('Kamera aktif. Posisikan wajah di dalam frame.');
        }

        stop() {
            this.stream?.getTracks().forEach(track => track.stop());
            this.stream = null;
            if (this.trackingTimer) {
                clearTimeout(this.trackingTimer);
                this.trackingTimer = null;
            }
        }

        async startFaceTracking() {
            this.root.classList.add('is-searching');

            try {
                this.faceDetector = await getMediaPipeDetector();
            } catch {
                this.faceDetector = this.nativeFaceDetector;
            }

            if (!this.faceDetector || !this.stream) {
                return;
            }

            const track = async () => {
                if (!this.stream || this.video.readyState < 2) {
                    return;
                }

                try {
                    const result = this.faceDetector instanceof MediaPipeFaceDetector
                        ? this.faceDetector.detectForVideo(this.video, performance.now())
                        : { detections: await this.faceDetector.detect(this.video) };
                    const face = result.detections?.[0];

                    if (face?.boundingBox) {
                        const box = face.boundingBox;
                        const videoWidth = this.video.videoWidth || 640;
                        const videoHeight = this.video.videoHeight || 480;
                        const originX = box.originX ?? box.x;
                        const originY = box.originY ?? box.y;
                        const centerX = 100 - ((originX + box.width / 2) / videoWidth * 100);
                        const centerY = (originY + box.height / 2) / videoHeight * 100;

                        this.root.style.setProperty('--face-x', `${centerX}%`);
                        this.root.style.setProperty('--face-y', `${centerY}%`);
                        const faceSize = Math.max(
                            box.width / videoWidth * 100,
                            box.height / videoHeight * 100,
                        );
                        this.root.style.setProperty('--face-size', `${faceSize}%`);
                        this.root.classList.add('is-tracking');
                        this.root.classList.remove('is-searching');
                    } else {
                        this.root.classList.add('is-searching');
                        this.root.classList.remove('is-tracking');
                    }
                } catch {
                    this.root.classList.add('is-searching');
                    this.root.classList.remove('is-tracking');
                }

                this.trackingTimer = setTimeout(track, 80);
            };

            track();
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

            return new Promise(resolve => this.canvas.toBlob(resolve, 'image/jpeg', 0.78));
        }

        async captureSequence(count = LIVENESS_FRAME_COUNT, interval = LIVENESS_FRAME_INTERVAL) {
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

            scanner.setStatus('Buka mulut sekali saat scan...', 40, 'scanning');

            try {
                const payload = await submitScan(scanner, form);
                const similarity = payload.similarity === undefined
                    ? null
                    : Number(payload.similarity).toFixed(3);
                const isRecognized = Boolean(payload.recognized);
                const distance = payload.distance === undefined || payload.distance === null
                    ? null
                    : Number(payload.distance).toFixed(3);
                const matchedName = payload.matched_user_name
                    ? ` Terdeteksi: ${payload.matched_user_name}.`
                    : '';

                scanner.setStatus(
                    `${payload.message || (isRecognized ? 'Berhasil.' : 'Wajah tidak dikenali.')}${similarity === null ? '' : ` Similarity: ${similarity}`}`,
                    100,
                    isRecognized ? 'success' : 'error',
                );

                renderResult(form, {
                    state: isRecognized
                        ? 'PASS · Recognized'
                        : (payload.matched_user_name ? 'FAIL · Wajah akun lain' : 'FAIL · Not recognized'),
                    details: `Similarity ${similarity ?? '—'} · Distance ${distance ?? '—'} · ${payload.response_time_ms || '—'} ms${matchedName}`,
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
