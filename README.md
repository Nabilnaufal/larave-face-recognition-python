# Biometric Shield — Face Recognition

<p align="center">
  <img src="https://img.shields.io/badge/BIOMETRIC_SHIELD-Face_Recognition-16212B?style=for-the-badge&logo=shield&logoColor=white" alt="Biometric Shield">
</p>

<p align="center">
  Sistem autentikasi biometrik lokal dengan kamera, Laravel, FastAPI, dan face embedding terenkripsi.
</p>

<p align="center">
  <a href="https://laravel.com/"><img alt="Laravel" src="https://img.shields.io/badge/Laravel-12-FF2D20?style=for-the-badge&logo=laravel&logoColor=white"></a>
  <a href="https://www.php.net/"><img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white"></a>
  <a href="https://fastapi.tiangolo.com/"><img alt="FastAPI" src="https://img.shields.io/badge/FastAPI-0.135-009688?style=for-the-badge&logo=fastapi&logoColor=white"></a>
  <a href="https://www.python.org/"><img alt="Python" src="https://img.shields.io/badge/Python-3.11-3776AB?style=for-the-badge&logo=python&logoColor=white"></a>
  <a href="https://www.mysql.com/"><img alt="MySQL" src="https://img.shields.io/badge/MySQL-Database-4479A1?style=for-the-badge&logo=mysql&logoColor=white"></a>
  <a href="https://opencv.org/"><img alt="OpenCV" src="https://img.shields.io/badge/OpenCV-Computer_Vision-5C3EE8?style=for-the-badge&logo=opencv&logoColor=white"></a>
  <a href="https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia"><img alt="Camera API" src="https://img.shields.io/badge/Camera_API-getUserMedia-111827?style=for-the-badge&logo=javascript&logoColor=F7DF1E"></a>
</p>

<p align="center">
  <b>Created by Naufal Nabil</b>
</p>

<p align="center">
  Project tugas Keamanan Komputer · Local biometric authentication lab
</p>

- Laravel menangani akun, session, database, dan UI.
- FastAPI menangani face detection, face embedding, recognition, dan liveness buka mulut.
- Frame kamera dikirim hanya saat scan dan tidak disimpan permanen.

## Logo & Teknologi

| Teknologi | Peran | Link |
| --- | --- | --- |
| Laravel 12 | Backend utama, routing, session, authentication, dan UI Blade | [laravel.com](https://laravel.com/) |
| PHP 8.3+ | Runtime aplikasi Laravel | [php.net](https://www.php.net/) |
| FastAPI | Service Computer Vision terpisah | [fastapi.tiangolo.com](https://fastapi.tiangolo.com/) |
| Python 3.11 | Runtime Face Recognition API | [python.org](https://www.python.org/) |
| face-recognition / dlib | Face detection, face landmark, dan embedding | [face_recognition](https://github.com/ageitgey/face_recognition) |
| OpenCV | Decode dan validasi frame gambar | [opencv.org](https://opencv.org/) |
| MySQL / MariaDB | Penyimpanan akun dan log eksperimen | [mysql.com](https://www.mysql.com/) |
| JavaScript Camera API | Preview kamera dan pengambilan frame bertahap | [MDN getUserMedia](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia) |

## Struktur kode

Pemisahan kode utama dibuat seperti berikut agar perubahan backend dan tampilan tidak saling bercampur:

```text
app/
├── Http/Controllers/     alur request, response, session, dan redirect
├── Http/Requests/        validasi input form dan frame kamera
├── Models/               representasi tabel database
└── Services/             komunikasi Face API dan enkripsi embedding

resources/views/          struktur halaman dan komponen Blade
public/css/               style dasar, komponen, halaman, dan responsive
public/js/                logic kamera, capture frame, dan submit form
routes/web.php            daftar URL dan middleware
```

Controller tidak lagi menyimpan markup HTML atau aturan CSS. Blade hanya menyusun tampilan menggunakan data dari controller, sedangkan validasi form berada di `app/Http/Requests` dan proses face embedding berada di service.

## Prasyarat

- PHP 8.3+ dan Composer
- Python 3.11 direkomendasikan karena `face-recognition` menggunakan dlib
- MySQL atau MariaDB untuk database aplikasi
- Browser dengan akses kamera
- Git diperlukan jika package Python perlu diambil dari repository

Python 3.14 mungkin dapat memasang sebagian dependency, tetapi dlib/face-recognition lebih aman dijalankan dengan Python 3.11.

## Konfigurasi `.env` Laravel

Salin `.env.example` menjadi `.env`, lalu sesuaikan database dan URL service:

```env
APP_URL=http://127.0.0.1:8000
FACE_API_URL=http://127.0.0.1:8001
FACE_API_TOKEN=local-face-api-token-change-me
FACE_RECOGNITION_THRESHOLD=0.60
```

Untuk MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=face_recognition
DB_USERNAME=root
DB_PASSWORD=
```

Buat database `face_recognition` terlebih dahulu melalui MySQL/MariaDB atau phpMyAdmin.

## Linux — Bash/Zsh

Buka terminal pertama dari root project:

```bash
sudo systemctl start mysql
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS face_recognition CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --port 8000
```

Buka terminal kedua untuk Face API:

```bash
cd face-recognition-api
python3.11 -m venv .venv311
source .venv311/bin/activate
python -m pip install -r requirements.txt
cp .env.example .env
python -m uvicorn main:app --reload --port 8001
```

Setelah Face API pernah di-install, pada run berikutnya **tidak perlu** menjalankan
`pip install` lagi. Cukup:

```bash
cd face-recognition-api
source .venv311/bin/activate
python -m uvicorn main:app --reload --port 8001
```

Untuk Fish shell, gunakan `source .venv311/bin/activate.fish`. Jika virtualenv yang
dipakai bernama `.venv`, sesuaikan kedua command tersebut dengan `.venv`.

Ulangi `python -m pip install -r requirements.txt` hanya setelah `requirements.txt`
berubah atau ketika dependency memang belum terpasang.

Jika menggunakan Fish shell:

```fish
cd face-recognition-api
python3.11 -m venv .venv311
source .venv311/bin/activate.fish
python -m pip install -r requirements.txt
python -m uvicorn main:app --reload --port 8001
```

Jika Python 3.11 belum ada, pasang Python 3.11 terlebih dahulu. Jangan menggunakan `pip install` tanpa virtualenv karena distro Linux dengan PEP 668 akan menolaknya.

## Windows — PowerShell

Buka PowerShell pertama dari root project:

```powershell
Start-Service MySQL80
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS face_recognition CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --port 8000
```

Buka PowerShell kedua untuk Face API:

```powershell
Set-Location face-recognition-api
py -3.11 -m venv .venv
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
Copy-Item .env.example .env
python -m uvicorn main:app --reload --port 8001
```

Jika memakai Command Prompt (`cmd.exe`), gunakan:

```bat
cd face-recognition-api
py -3.11 -m venv .venv
.venv\Scripts\activate.bat
python -m pip install -r requirements.txt
copy .env.example .env
python -m uvicorn main:app --reload --port 8001
```

Jika instalasi dlib gagal di Windows, pasang Visual Studio Build Tools dengan workload **Desktop development with C++**, lalu ulangi instalasi di virtualenv.

## Verifikasi service

Pastikan terminal FastAPI tetap berjalan. Dari terminal lain:

Linux/macOS:

```bash
curl http://127.0.0.1:8001/health
```

PowerShell:

```powershell
Invoke-RestMethod http://127.0.0.1:8001/health
```

Hasil yang diharapkan:

```json
{"status":"ok","face_engine":"face_recognition"}
```

Kemudian buka `http://127.0.0.1:8000` di browser. Kamera membutuhkan localhost atau HTTPS; jangan membuka aplikasi melalui file HTML langsung.

## Alur penggunaan

1. Buka **Daftar wajah baru**.
2. Isi nama, email, password, izinkan kamera, lalu buka mulut sekali saat pendaftaran.
3. Buka halaman login. Sistem mengambil beberapa frame dan meminta buka mulut sebelum mencocokkan wajah.
4. Jika cocok, user diarahkan ke dashboard.
5. Buka **Biometric test** untuk menguji jarak, pencahayaan, dan kemiripan wajah.
6. Hasil PASS, FAIL, similarity, response time, dan error dicatat di tabel.
7. Gunakan **Export CSV** untuk mengunduh data eksperimen atau tombol **Hapus** untuk menghapus record tertentu.

## Threshold dan keamanan

`FACE_RECOGNITION_THRESHOLD` default `0.72` dan dapat diubah tanpa menyentuh kode. Skor API menggunakan `1 / (1 + distance)` dari embedding dlib. Nilai `0.72` setara dengan jarak sekitar `0.389`; threshold harus dikalibrasi dengan data eksperimen aktual dan bukan angka universal.

Embedding disimpan sebagai JSON terenkripsi menggunakan `Crypt::encryptString` dan tidak dikirim ke browser. FastAPI dilindungi `X-Face-API-Key`, frame tidak ditulis ke disk, dan pesan error internal tidak ditampilkan sebagai stack trace.

Endpoint login biometrik dibatasi maksimal 5 percobaan per menit per alamat IP. Login
otomatis berkala dimatikan agar kamera tidak mengirim request tanpa batas.

Liveness yang digunakan adalah anti-spoofing dasar berbasis satu bukaan mulut. Browser mengambil
maksimal 20 frame dengan interval pendek dan service berhenti mengevaluasi ketika pola
mulut terbuka ditemukan. Ini bukan verifikasi kedalaman 3D; video
replay yang berisi bukaan mulut masih mungkin lolos. Untuk produksi gunakan depth/IR camera
atau model face anti-spoofing khusus, HTTPS, token rahasia yang kuat, dan batasi akses
FastAPI ke Laravel saja.

Preview kamera memiliki kotak tracker biru yang mengikuti wajah menggunakan MediaPipe
Face Detector. Model tracker dimuat saat halaman kamera dibuka; koneksi internet perlu
tersedia saat pertama kali membuka halaman tersebut.

## Pengujian laporan

Gunakan `/biometric-test` untuk minimal menguji:

- Jarak: 20 cm, 50 cm, 100 cm, 150 cm
- Pencahayaan: terang, normal, redup, sangat redup
- Kemiripan: user terdaftar, orang lain, dan wajah relatif mirip

Catat similarity, recognition result, response time, kondisi, timestamp, dan error aktual.

## Troubleshooting

### `externally-managed-environment`

Virtualenv belum aktif. Gunakan `python -m pip` setelah aktivasi:

```bash
source face-recognition-api/.venv311/bin/activate
python -m pip install -r face-recognition-api/requirements.txt
```

Pada Fish gunakan `activate.fish`; pada Windows PowerShell gunakan `.\.venv\Scripts\Activate.ps1`.

### `face_recognition_models` atau `pkg_resources` tidak ditemukan

Pastikan requirements terbaru terpasang:

```bash
python -m pip install -r requirements.txt
python -m pip install "setuptools<81"
```

### FastAPI tidak tersedia

Pastikan `python --version` dan `python -m pip --version` menunjuk ke virtualenv yang sama, lalu jalankan ulang instalasi requirements.

### Database tidak bisa tersambung

Pastikan MySQL/MariaDB berjalan, database `face_recognition` sudah dibuat, dan nilai `DB_*` di `.env` benar. Jalankan `php artisan config:clear` setelah mengubah `.env`, lalu ulangi `php artisan migrate`.

### Kamera tidak aktif

Izinkan kamera di browser dan akses aplikasi melalui `http://127.0.0.1:8000` atau HTTPS. Pastikan kamera tidak sedang dipakai aplikasi lain.
