<x-layouts.app title="Biometric Shield">
    <section class="welcome-shell">
        <p class="eyebrow">Local biometric authentication</p>
        <h1>Biometric <span>Shield</span></h1>
        <p class="muted welcome-copy">
            Sistem autentikasi lokal dengan face recognition, liveness check, dan embedding biometrik terenkripsi.
        </p>

        <div class="welcome-actions">
            <a class="primary-button" href="{{ route('login') }}">Masuk dengan wajah</a>
            <a class="text-link" href="{{ route('register') }}">Daftar wajah baru →</a>
        </div>
    </section>
</x-layouts.app>
