<x-layouts.app title="Register Biometric Shield">
    <section class="narrow-shell">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Enrollment · 02</p>
                <h1>Daftarkan identitas</h1>
                <p class="muted">Buat akun lalu ambil satu frame wajah terbaik untuk membuat embedding biometrik.</p>
            </div>
            <a class="text-link" href="{{ route('login') }}">← Kembali ke login</a>
        </div>

        <div class="register-grid">
            <div class="card form-card">
                <form
                    data-face-form
                    action="{{ route('register.store') }}"
                    method="POST"
                    data-scanner-id="register"
                >
                    @csrf
                    <label>
                        Nama lengkap
                        <input type="text" name="name" required value="{{ old('name') }}" placeholder="Naufal">
                    </label>
                    <label>
                        Email
                        <input type="email" name="email" required value="{{ old('email') }}" placeholder="naufal@example.test">
                    </label>
                    <div class="form-row">
                        <label>
                            Password
                            <input type="password" name="password" required minlength="8">
                        </label>
                        <label>
                            Ulangi password
                            <input type="password" name="password_confirmation" required minlength="8">
                        </label>
                    </div>
                    <button class="primary-button full" type="submit" data-submit>Daftarkan wajah & akun</button>
                </form>
            </div>

            <div class="card camera-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">Live capture</p>
                        <h2>Scan wajah</h2>
                    </div>
                    <span class="badge blue">1 frame</span>
                </div>
                <x-face-scanner id="register" compact status="Tekan tombol pendaftaran, lalu kedipkan mata sekali saat scan." />
                <ul class="check-list">
                    <li>Hadap kamera secara langsung</li>
                    <li>Pastikan hanya satu wajah terlihat</li>
                    <li>Gunakan pencahayaan yang cukup</li>
                </ul>
            </div>
        </div>
    </section>
</x-layouts.app>
