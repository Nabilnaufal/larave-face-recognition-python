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
DEFAULT_THRESHOLD = float(os.getenv("FACE_RECOGNITION_THRESHOLD", "0.72"))
MAX_IMAGE_BYTES = 5 * 1024 * 1024
MAX_LIVENESS_FRAMES = 20
MOUTH_OPEN_THRESHOLD = float(os.getenv("FACE_MOUTH_OPEN_THRESHOLD", "0.18"))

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


def mouth_opening_ratio(
    top_lip: list[tuple[int, int]],
    bottom_lip: list[tuple[int, int]],
) -> float:
    """Return the vertical mouth opening normalized by mouth width."""
    if len(top_lip) < 7 or len(bottom_lip) < 4:
        return 0.0

    upper_middle = np.array(top_lip[3])
    lower_middle = np.array(bottom_lip[3])
    left_corner = np.array(top_lip[0])
    right_corner = np.array(top_lip[6])
    mouth_width = np.linalg.norm(left_corner - right_corner)

    return float(np.linalg.norm(upper_middle - lower_middle) / mouth_width) if mouth_width else 0.0


def detect_liveness(rgb_images: list[np.ndarray]) -> dict[str, Any]:
    """Require one frame with the mouth open during the camera sequence."""
    if len(rgb_images) < 5:
        raise HTTPException(status_code=422, detail="Liveness membutuhkan beberapa frame kamera.")
    if len(rgb_images) > MAX_LIVENESS_FRAMES:
        raise HTTPException(status_code=422, detail="Jumlah frame liveness terlalu banyak.")

    for index, image in enumerate(rgb_images):
        # Liveness hanya membutuhkan landmark mulut. Memperkecil frame mengurangi
        # biaya HOG/landmark tanpa mengubah embedding frame terakhir.
        height, width = image.shape[:2]
        scale = min(1.0, 480 / max(height, width))
        if scale < 1.0:
            image = cv2.resize(image, (int(width * scale), int(height * scale)), interpolation=cv2.INTER_AREA)

        locations = face_recognition.face_locations(image, model="hog")
        if len(locations) != 1:
            raise HTTPException(status_code=422, detail="Pastikan satu wajah terlihat selama liveness scan.")
        landmarks = face_recognition.face_landmarks(image, locations)
        if not landmarks or any(key not in landmarks[0] for key in ("top_lip", "bottom_lip")):
            raise HTTPException(status_code=422, detail="Mulut tidak dapat dibaca. Hadap kamera dan gunakan cahaya cukup.")

        current = landmarks[0]
        mouth_ratio = mouth_opening_ratio(current["top_lip"], current["bottom_lip"])

        # One clearly open-mouth frame is enough; closing the mouth is not required.
        if mouth_ratio >= MOUTH_OPEN_THRESHOLD:
            return {
                "success": True,
                "liveness": True,
                "mouth_detected": True,
                "frames": index + 1,
                "message": "Liveness verified",
            }

    return {
        "success": True,
        "liveness": False,
        "mouth_detected": False,
        "frames": len(rgb_images),
        "message": "Please open your mouth once during the scan",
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
    if not 5 <= len(images) <= MAX_LIVENESS_FRAMES:
        raise HTTPException(status_code=422, detail="Liveness membutuhkan 5 sampai 20 frame kamera.")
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
    best: tuple[float, float, int | str | None] = (0.0, float("inf"), None)
    for candidate in candidates:
        try:
            candidate_embedding = np.array(candidate["embedding"], dtype=np.float64)
            if candidate_embedding.shape != probe.shape:
                continue
            distance = float(np.linalg.norm(probe - candidate_embedding))
            score = similarity_from_distance(distance)
            if score > best[0]:
                best = (score, distance, candidate.get("user_id"))
        except (KeyError, TypeError, ValueError):
            continue

    recognized = best[2] is not None and best[0] >= max(0.0, min(1.0, threshold))
    return {
        "success": True,
        "recognized": recognized,
        # Keep the best candidate even below threshold so the application can
        # explain which registered account was detected during a test.
        "matched_user_id": best[2],
        "user_id": best[2] if recognized else None,
        "similarity": best[0],
        "distance": None if best[2] is None else round(best[1], 5),
        "threshold": threshold,
        "message": "Face recognized" if recognized else "Face not recognized",
    }
