<x-layouts.app title="Biometric Login">
    <section class="auth-grid">
        <div class="intro-panel">
            <p class="eyebrow">Computer Security Lab · 01</p>
            <h1>Kenali pengguna.<br><span>Jaga akses.</span></h1>
            <p class="muted intro-copy">Autentikasi lokal menggunakan face recognition. Kamera hanya dikirim saat proses scan dan tidak disimpan sebagai video.</p>
            <div class="feature-list">
                <div><span>01</span><p>Face embedding terenkripsi</p></div>
                <div><span>02</span><p>Threshold dapat diuji</p></div>
                <div><span>03</span><p>Service vision terpisah</p></div>
            </div>
        </div>

        <div class="card auth-card">
            <div class="card-heading">
                <div><p class="eyebrow">Secure access</p><h2>Biometric login</h2></div>
                <span class="status-dot"><i></i> LOCAL</span>
            </div>
            <x-face-scanner id="login" :auto-scan="true" :scan-line="true" />
            <div class="meter"><span data-meter></span></div>
            <form
                data-face-form
                action="{{ route('login.biometric') }}"
                method="POST"
                data-scanner-id="login"
            >
                @csrf
                <button class="primary-button full" type="submit" data-submit>Scan wajah + liveness</button>
            </form>
            <p class="switch-text">Belum punya akun? <a href="{{ route('register') }}">Daftar wajah baru</a></p>
            <p class="privacy-note">🔒 Embedding tidak ditampilkan di browser.</p>
        </div>
    </section>
</x-layouts.app>
