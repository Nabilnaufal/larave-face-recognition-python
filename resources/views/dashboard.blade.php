<x-layouts.app title="Biometric Dashboard">
    <section class="narrow-shell">
        <div class="dashboard-hero">
            <div>
                <p class="eyebrow">Authenticated session</p>
                <h1>Selamat datang, {{ $user->name }}</h1>
                <p class="muted">Akses diberikan melalui verifikasi biometrik lokal.</p>
            </div>
            <span class="verified-pill">✓ VERIFIED</span>
        </div>

        <div class="dashboard-grid">
            <div class="card success-card">
                <div class="success-icon">✓</div>
                <p class="eyebrow green">Authentication success</p>
                <h2>Identitas terverifikasi</h2>
                <p class="muted">Face Recognition berhasil mencocokkan wajah dengan data terdaftar.</p>
                <div class="success-line"><span>Metode login</span><strong>Face Recognition</strong></div>
                <div class="success-line"><span>Last verification</span><strong>{{ $verifiedTime }}</strong></div>
            </div>

            <div class="card quick-card">
                <p class="eyebrow">Eksperimen</p>
                <h2>Uji keamanan biometrik</h2>
                <p class="muted">Catat pengaruh jarak, pencahayaan, dan kemiripan wajah terhadap sistem.</p>
                <a class="primary-button full" href="{{ route('biometric-test') }}">Buka biometric test →</a>
                <div class="mini-stat"><strong>{{ $user->face_registered_at ? 'Terdaftar' : 'Belum' }}</strong><span>Status embedding</span></div>
            </div>
        </div>
    </section>
</x-layouts.app>
