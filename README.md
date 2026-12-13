# Biometric Shield — Face Recognition

<p align="center">
  <img src="https://img.shields.io/badge/BIOMETRIC_SHIELD-Face_Recognition-16212B?style=for-the-badge&logo=shield&logoColor=white" alt="Biometric Shield">
</p>

<p align="center">
  A local biometric authentication system built with a camera, Laravel, FastAPI, and encrypted face embeddings.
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
  Computer Security course project · Local biometric authentication lab
</p>

- Laravel handles accounts, sessions, the database, and the UI.
- FastAPI handles face detection, face embedding, recognition, and open-mouth liveness.
- Camera frames are sent only during a scan and are never stored permanently.

## Logo & Tech Stack

| Technology | Role | Link |
| --- | --- | --- |
| Laravel 12 | Main backend, routing, sessions, authentication, and Blade UI | [laravel.com](https://laravel.com/) |
| PHP 8.3+ | Runtime for the Laravel application | [php.net](https://www.php.net/) |
| FastAPI | Separate Computer Vision service | [fastapi.tiangolo.com](https://fastapi.tiangolo.com/) |
| Python 3.11 | Runtime for the Face Recognition API | [python.org](https://www.python.org/) |
| face-recognition / dlib | Face detection, face landmarks, and embeddings | [face_recognition](https://github.com/ageitgey/face_recognition) |
| OpenCV | Decoding and validating image frames | [opencv.org](https://opencv.org/) |
| MySQL / MariaDB | Storage for accounts and experiment logs | [mysql.com](https://www.mysql.com/) |
| JavaScript Camera API | Camera preview and incremental frame capture | [MDN getUserMedia](https://developer.mozilla.org/en-US/docs/Web/API/MediaDevices/getUserMedia) |

## Code structure

The main code is split up as follows so that backend and presentation changes don't get mixed together:

```text
app/
├── Http/Controllers/     request, response, session, and redirect flow
├── Http/Requests/        form input and camera frame validation
├── Models/               database table representations
└── Services/             Face API communication and embedding encryption

resources/views/          page structure and Blade components
public/css/               base styles, components, pages, and responsive rules
public/js/                camera logic, frame capture, and form submission
routes/web.php            list of URLs and middleware
```

Controllers no longer hold HTML markup or CSS rules. Blade only composes the view from data provided by the controller, while form validation lives in `app/Http/Requests` and the face embedding process lives in a service.

## Prerequisites

- PHP 8.3+ and Composer
- Python 3.11 is recommended because `face-recognition` uses dlib
- MySQL or MariaDB for the application database
- A browser with camera access
- Git is required if Python packages need to be pulled from a repository

Python 3.14 may be able to install some dependencies, but dlib/face-recognition is safer to run with Python 3.11.

## Laravel `.env` configuration

Copy `.env.example` to `.env`, then adjust the database and service URLs:

```env
APP_URL=http://127.0.0.1:8000
FACE_API_URL=http://127.0.0.1:8001
FACE_API_TOKEN=local-face-api-token-change-me
FACE_RECOGNITION_THRESHOLD=0.60
```

For MySQL:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=face_recognition
DB_USERNAME=root
DB_PASSWORD=
```

Create the `face_recognition` database first through MySQL/MariaDB or phpMyAdmin.

## Linux — Bash/Zsh

Open a first terminal from the project root:

```bash
sudo systemctl start mysql
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS face_recognition CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --port 8000
```

Open a second terminal for the Face API:

```bash
cd face-recognition-api
python3.11 -m venv .venv311
source .venv311/bin/activate
python -m pip install -r requirements.txt
cp .env.example .env
python -m uvicorn main:app --reload --port 8001
```

Once the Face API has been installed, you **don't need** to run
`pip install` again on subsequent runs. Just run:

```bash
cd face-recognition-api
source .venv311/bin/activate
python -m uvicorn main:app --reload --port 8001
```

For the Fish shell, use `source .venv311/bin/activate.fish`. If the virtualenv
in use is named `.venv`, adjust both commands to `.venv`.

Repeat `python -m pip install -r requirements.txt` only after `requirements.txt`
changes or when the dependencies really aren't installed yet.

If you're using the Fish shell:

```fish
cd face-recognition-api
python3.11 -m venv .venv311
source .venv311/bin/activate.fish
python -m pip install -r requirements.txt
python -m uvicorn main:app --reload --port 8001
```

If Python 3.11 isn't available, install Python 3.11 first. Don't use `pip install` without a virtualenv, because Linux distros with PEP 668 will reject it.

## Windows — PowerShell

Open a first PowerShell from the project root:

```powershell
Start-Service MySQL80
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS face_recognition CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --port 8000
```

Open a second PowerShell for the Face API:

```powershell
Set-Location face-recognition-api
py -3.11 -m venv .venv
Set-ExecutionPolicy -Scope Process -ExecutionPolicy Bypass
.\.venv\Scripts\Activate.ps1
python -m pip install -r requirements.txt
Copy-Item .env.example .env
python -m uvicorn main:app --reload --port 8001
```

If you're using Command Prompt (`cmd.exe`), use:

```bat
cd face-recognition-api
py -3.11 -m venv .venv
.venv\Scripts\activate.bat
python -m pip install -r requirements.txt
copy .env.example .env
python -m uvicorn main:app --reload --port 8001
```

If the dlib installation fails on Windows, install Visual Studio Build Tools with the **Desktop development with C++** workload, then repeat the installation inside the virtualenv.

## Service verification

Make sure the FastAPI terminal stays running. From another terminal:

Linux/macOS:

```bash
curl http://127.0.0.1:8001/health
```

PowerShell:

```powershell
Invoke-RestMethod http://127.0.0.1:8001/health
```

Expected result:

```json
{"status":"ok","face_engine":"face_recognition"}
```

Then open `http://127.0.0.1:8000` in your browser. The camera requires localhost or HTTPS; don't open the application through a plain HTML file.

## Usage flow

1. Open **Register new face**.
2. Fill in name, email, and password, allow camera access, then open your mouth once during registration.
3. Open the login page. The system grabs several frames and asks you to open your mouth before matching the face.
4. If it matches, the user is redirected to the dashboard.
5. Open **Biometric test** to test distance, lighting, and face similarity.
6. PASS, FAIL, similarity, response time, and error results are recorded in the table.
7. Use **Export CSV** to download the experiment data, or the **Delete** button to remove a specific record.

## Threshold and security

`FACE_RECOGNITION_THRESHOLD` defaults to `0.72` and can be changed without touching the code. The API score uses `1 / (1 + distance)` from the dlib embedding. A value of `0.72` is equivalent to a distance of about `0.389`; the threshold must be calibrated with actual experiment data and is not a universal number.

Embeddings are stored as encrypted JSON using `Crypt::encryptString` and are never sent to the browser. FastAPI is protected by `X-Face-API-Key`, frames are not written to disk, and internal error messages are not shown as stack traces.

The biometric login endpoint is limited to a maximum of 5 attempts per minute per IP address. Periodic
automatic login is disabled so the camera doesn't send unlimited requests.

The liveness check used is basic anti-spoofing based on a single mouth opening. The browser captures
a maximum of 20 frames at short intervals and the service stops evaluating once an open-mouth
pattern is found. This is not 3D depth verification; a replay video containing a mouth opening can
still pass. For production, use a depth/IR camera or a dedicated face anti-spoofing model, HTTPS,
a strong secret token, and restrict FastAPI access to Laravel only.

The camera preview has a blue tracker box that follows the face using MediaPipe
Face Detector. The tracker model is loaded when the camera page is opened; an internet connection
needs to be available the first time that page is opened.

## Report testing

Use `/biometric-test` to test at least:

- Distance: 20 cm, 50 cm, 100 cm, 150 cm
- Lighting: bright, normal, dim, very dim
- Similarity: registered user, another person, and a relatively similar face

Record the similarity, recognition result, response time, conditions, timestamp, and actual errors.

## Troubleshooting

### `externally-managed-environment`

The virtualenv isn't active. Use `python -m pip` after activation:

```bash
source face-recognition-api/.venv311/bin/activate
python -m pip install -r face-recognition-api/requirements.txt
```

On Fish use `activate.fish`; on Windows PowerShell use `.\.venv\Scripts\Activate.ps1`.

### `face_recognition_models` or `pkg_resources` not found

Make sure the latest requirements are installed:

```bash
python -m pip install -r requirements.txt
python -m pip install "setuptools<81"
```

### FastAPI not available

Make sure `python --version` and `python -m pip --version` point to the same virtualenv, then re-run the requirements installation.

### Database can't connect

Make sure MySQL/MariaDB is running, the `face_recognition` database has been created, and the `DB_*` values in `.env` are correct. Run `php artisan config:clear` after changing `.env`, then re-run `php artisan migrate`.

### Camera not active

Allow the camera in your browser and access the application via `http://127.0.0.1:8000` or HTTPS. Make sure the camera isn't being used by another application.
