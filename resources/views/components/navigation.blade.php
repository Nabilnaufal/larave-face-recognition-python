<header class="topbar">
    @auth
        <a class="brand" href="{{ route('dashboard') }}">
    @else
        <a class="brand" href="{{ route('login') }}">
    @endauth
        <span class="brand-mark" aria-hidden="true">◉</span>
        BIOMETRIC SHIELD
    </a>

    @auth
        <nav class="nav-links" aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <a href="{{ route('biometric-test') }}">Biometric test</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button class="link-button" type="submit">Keluar</button>
            </form>
        </nav>
    @endauth
</header>
