# Biometric Shield — Face API

Service Computer Vision untuk aplikasi Laravel. Service tidak menyimpan frame kamera ke disk.

## 1. Instalasi pertama kali

Bagian ini cukup dilakukan sekali, atau ketika dependency berubah. Jangan menjalankan
`pip install -r requirements.txt` setiap kali ingin menyalakan service.

### Linux — Fish shell

Dari root project:

```fish
cd ~/Desktop/face-recognition/face-recognition-api
```

Gunakan satu virtualenv saja. Pada project ini virtualenv yang sudah tersedia adalah `.venv311`.

Aktifkan virtualenv dengan file khusus Fish:

```fish
source .venv311/bin/activate.fish
```

Install dependency:

```fish
python -m pip install -r requirements.txt
```

Siapkan file environment jika belum ada:

```fish
cp .env.example .env
```

Cek dependency:

```fish
python -c "import cv2, face_recognition; print('dependency OK')"
```

## 2. Menjalankan setelah pernah install

Setiap kali membuka terminal baru, cukup aktifkan virtualenv lalu jalankan Uvicorn.
Tidak perlu install requirements lagi:

### Fish

```fish
cd ~/Desktop/face-recognition/face-recognition-api
source .venv311/bin/activate.fish
python -m uvicorn main:app --reload --port 8001
```

### Bash/Zsh

```bash
cd ~/Desktop/face-recognition/face-recognition-api
source .venv311/bin/activate
python -m uvicorn main:app --reload --port 8001
```

Alternatif tanpa aktivasi virtualenv:

```bash
cd ~/Desktop/face-recognition/face-recognition-api
.venv311/bin/python -m uvicorn main:app --reload --port 8001
```

Ulangi instalasi hanya jika `requirements.txt` berubah:

```bash
python -m pip install -r requirements.txt
```

### Jika `.venv311` belum ada

Python 3.11 direkomendasikan karena `face-recognition` menggunakan dlib:

```fish
python3.11 -m venv .venv311
source .venv311/bin/activate.fish
python -m pip install -r requirements.txt
cp .env.example .env
```

Jangan menjalankan `source .venv311/bin/activate.fish` lalu `source .venv/bin/activate.fish` secara berurutan. Pilih satu virtualenv. Jika `.venv` yang aktif, dependency juga harus di-install ke `.venv`.

## 3. Menjalankan Face API

Perintah harian yang sama seperti bagian sebelumnya:

Terminal Face API:

```fish
cd ~/Desktop/face-recognition/face-recognition-api
source .venv311/bin/activate.fish
python -m uvicorn main:app --reload --port 8001
```

Biarkan terminal ini tetap terbuka. Jangan menjalankan perintah tersebut dari Python sistem.

Cara tanpa aktivasi virtualenv:

```fish
cd ~/Desktop/face-recognition/face-recognition-api
.venv311/bin/python -m uvicorn main:app --reload --port 8001
```

## 4. Urutan menjalankan seluruh aplikasi

Gunakan tiga terminal terpisah.

### Terminal 1 — database

```bash
sudo systemctl start mysql
```

### Terminal 2 — Laravel

```bash
cd ~/Desktop/face-recognition
php artisan serve --port 8000
```

### Terminal 3 — Face API

```fish
cd ~/Desktop/face-recognition/face-recognition-api
source .venv311/bin/activate.fish
python -m uvicorn main:app --reload --port 8001
```

Setelah ketiga service berjalan, buka:

```text
http://127.0.0.1:8000
```

## 5. Cek Face API

Dari terminal lain:

```bash
curl http://127.0.0.1:8001/health
```

Response yang benar:

```json
{"status":"ok","face_engine":"face_recognition"}
```

`face_recognition` menggunakan embedding 128 dimensi dari dlib. Skor API adalah `1 / (1 + distance)` dan threshold `0.72` adalah nilai awal yang lebih ketat untuk mengurangi false positive pada eksperimen lokal.

Liveness meminta satu frame ketika mulut terbuka. Browser mengambil maksimal
20 frame dengan interval pendek agar bukaan mulut normal lebih mudah tertangkap. Frame tidak
disimpan ke disk; frame terakhir digunakan untuk proses recognition.

## 6. Windows

Untuk Windows PowerShell, gunakan virtualenv dengan perintah berikut:

```powershell
cd face-recognition-api
py -3.11 -m venv .venv
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
Copy-Item .env.example .env
python -m uvicorn main:app --reload --port 8001
```

Jika dlib gagal dibangun di Windows, pasang Visual Studio Build Tools dengan workload **Desktop development with C++**.
