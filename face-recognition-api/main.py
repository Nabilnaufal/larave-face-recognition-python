import json
import os
from typing import Annotated, Any

import cv2
import numpy as np
from fastapi import Depends, FastAPI, File, Form, Header, HTTPException, UploadFile

try:
    import face_recognition
except ImportError:  # pragma: no cover - reported as a useful API error at runtime
    face_recognition = None


API_TOKEN = os.getenv("FACE_API_TOKEN", "local-face-api-token-change-me")
DEFAULT_THRESHOLD = float(os.getenv("FACE_RECOGNITION_THRESHOLD", "0.60"))
MAX_IMAGE_BYTES = 5 * 1024 * 1024

app = FastAPI(title="Biometric Shield Face API", version="1.0.0")


def require_api_key(api_key: Annotated[str | None, Header(alias="X-Face-API-Key")] = None) -> None:
    if not api_key or api_key != API_TOKEN:
        raise HTTPException(status_code=401, detail="Invalid face service credentials")


async def read_image(image: UploadFile) -> np.ndarray:
    # Laravel's multipart client may label an in-memory attachment as octet-stream;
    # the decoded bytes below remain the source of truth for format validation.
    if image.content_type not in {"image/jpeg", "image/png", "image/webp", "application/octet-stream"}:
        raise HTTPException(status_code=422, detail="Invalid image format")
    content = await image.read(MAX_IMAGE_BYTES + 1)
    if len(content) > MAX_IMAGE_BYTES:
        raise HTTPException(status_code=413, detail="Image is too large")
    decoded = cv2.imdecode(np.frombuffer(content, dtype=np.uint8), cv2.IMREAD_COLOR)
    if decoded is None:
        raise HTTPException(status_code=422, detail="Invalid image data")
    return cv2.cvtColor(decoded, cv2.COLOR_BGR2RGB)


def get_embedding(rgb_image: np.ndarray) -> list[float]:
    if face_recognition is None:
        raise HTTPException(
            status_code=503,
            detail="Face engine belum terpasang. Jalankan pip install -r requirements.txt.",
        )

    locations = face_recognition.face_locations(rgb_image, model="hog")
    if not locations:
        raise HTTPException(status_code=422, detail="Tidak ada wajah yang terdeteksi.")
    if len(locations) > 1:
        raise HTTPException(status_code=422, detail="Pastikan hanya satu wajah terlihat.")
    top, right, bottom, left = locations[0]
    if min(right - left, bottom - top) < 80:
        raise HTTPException(status_code=422, detail="Wajah terlalu kecil. Dekatkan wajah ke kamera.")
    encodings = face_recognition.face_encodings(rgb_image, locations, num_jitters=1)
    if not encodings:
        raise HTTPException(status_code=422, detail="Embedding wajah tidak dapat dibuat.")
    return [float(value) for value in encodings[0]]


def eye_aspect_ratio(eye: list[tuple[int, int]]) -> float:
    if len(eye) != 6:
        return 1.0
    vertical_a = np.linalg.norm(np.array(eye[1]) - np.array(eye[5]))
    vertical_b = np.linalg.norm(np.array(eye[2]) - np.array(eye[4]))
    horizontal = np.linalg.norm(np.array(eye[0]) - np.array(eye[3]))
    return float((vertical_a + vertical_b) / (2.0 * horizontal)) if horizontal else 1.0


def detect_liveness(rgb_images: list[np.ndarray]) -> dict[str, Any]:
    """Require an open -> closed -> open eye transition across camera frames."""
    if len(rgb_images) < 5:
        raise HTTPException(status_code=422, detail="Liveness membutuhkan beberapa frame kamera.")

    ears: list[float] = []
    for image in rgb_images:
        locations = face_recognition.face_locations(image, model="hog")
        if len(locations) != 1:
            raise HTTPException(status_code=422, detail="Pastikan satu wajah terlihat selama liveness scan.")
        landmarks = face_recognition.face_landmarks(image, locations)
        if not landmarks or any(key not in landmarks[0] for key in ("left_eye", "right_eye")):
            raise HTTPException(status_code=422, detail="Mata tidak dapat dibaca. Hadap kamera dan gunakan cahaya cukup.")

        current = landmarks[0]
        left_ear = eye_aspect_ratio(current["left_eye"])
        right_ear = eye_aspect_ratio(current["right_eye"])
        ears.append((left_ear + right_ear) / 2.0)

    # dlib landmark EAR is normally around 0.25-0.35 when open and drops below
    # this value during a blink. The values are intentionally configurable.
    closed_threshold = 0.21
    open_threshold = 0.24
    opened_before = any(ear >= open_threshold for ear in ears[: max(1, len(ears) // 3)])
    closed_at = next((index for index, ear in enumerate(ears) if opened_before and ear < closed_threshold), None)
    opened_after = closed_at is not None and any(ear >= open_threshold for ear in ears[closed_at + 1 :])
    liveness = bool(opened_before and closed_at is not None and opened_after)

    return {
        "success": True,
        "liveness": liveness,
        "blink_detected": liveness,
        "frames": len(rgb_images),
        "message": "Liveness verified" if liveness else "Please blink once during the scan",
    }


def similarity_from_distance(distance: float) -> float:
    # Converts dlib distance into a bounded, human-readable similarity score.
    # The threshold is configurable and must be calibrated with local experiments.
    return round(1.0 / (1.0 + max(0.0, distance)), 5)


@app.get("/health")
def health() -> dict[str, Any]:
    return {"status": "ok", "face_engine": "face_recognition" if face_recognition else "missing"}


@app.post("/face/register", dependencies=[Depends(require_api_key)])
async def register_face(image: UploadFile = File(...)) -> dict[str, Any]:
    embedding = get_embedding(await read_image(image))
    return {"success": True, "embedding": embedding, "message": "Face embedding created"}


@app.post("/face/liveness", dependencies=[Depends(require_api_key)])
async def liveness_check(
    images: list[UploadFile] = File(...),
) -> dict[str, Any]:
    if face_recognition is None:
        raise HTTPException(status_code=503, detail="Face engine belum terpasang. Jalankan pip install -r requirements.txt.")
    rgb_images = [await read_image(image) for image in images]
    return detect_liveness(rgb_images)


@app.post("/face/recognize", dependencies=[Depends(require_api_key)])
async def recognize_face(
    image: UploadFile = File(...),
    face_embeddings: str = Form(...),
    threshold: float = Form(DEFAULT_THRESHOLD),
) -> dict[str, Any]:
    try:
        candidates = json.loads(face_embeddings)
        if not isinstance(candidates, list):
            raise ValueError
    except (json.JSONDecodeError, ValueError):
        raise HTTPException(status_code=422, detail="Invalid registered face data")

    if not candidates:
        return {"success": True, "recognized": False, "similarity": 0, "message": "Belum ada wajah terdaftar."}

    probe = np.array(get_embedding(await read_image(image)), dtype=np.float64)
    best: tuple[float, int | str | None] = (0.0, None)
    for candidate in candidates:
        try:
            candidate_embedding = np.array(candidate["embedding"], dtype=np.float64)
            if candidate_embedding.shape != probe.shape:
                continue
            distance = float(np.linalg.norm(probe - candidate_embedding))
            score = similarity_from_distance(distance)
            if score > best[0]:
                best = (score, candidate.get("user_id"))
        except (KeyError, TypeError, ValueError):
            continue

    recognized = best[1] is not None and best[0] >= max(0.0, min(1.0, threshold))
    return {
        "success": True,
        "recognized": recognized,
        "user_id": best[1] if recognized else None,
        "similarity": best[0],
        "threshold": threshold,
        "message": "Face recognized" if recognized else "Face not recognized",
    }
