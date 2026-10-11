@props([
    'id',
    'compact' => false,
    'autoScan' => false,
    'status' => 'Mengaktifkan kamera...',
    'scanLine' => false,
])

<div
    class="scanner {{ $compact ? 'compact' : '' }}"
    data-scanner="{{ $id }}"
    @if ($autoScan) data-auto-scan="true" @endif
>
    <video autoplay muted playsinline></video>
    <canvas hidden></canvas>

    <div class="scanner-overlay" aria-hidden="true">
        <span class="corner tl"></span>
        <span class="corner tr"></span>
        <span class="corner bl"></span>
        <span class="corner br"></span>
        @if ($scanLine)
            <span class="scan-line"></span>
        @endif
    </div>

    <span class="face-tracker"><i></i></span>

    <div class="scanner-placeholder">
        <span class="camera-icon" aria-hidden="true">⌾</span>
        <span>Camera preview</span>
    </div>
</div>
<p class="scanner-status" data-status>{{ $status }}</p>
