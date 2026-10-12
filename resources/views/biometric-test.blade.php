<x-layouts.app title="Biometric Security Test">
    <section class="narrow-shell">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Experiment log · 03</p>
                <h1>Biometric security test</h1>
                <p class="muted">Kondisi diisi manual. Hasil recognition, identitas wajah, similarity, dan response time dicatat untuk laporan eksperimen.</p>
            </div>
            <span class="threshold-chip">Threshold {{ number_format($threshold, 2) }}</span>
        </div>

        <div class="test-grid">
            <div class="card camera-card">
                <div class="card-heading">
                    <div>
                        <p class="eyebrow">Live capture</p>
                        <h2>{{ $user->name }}</h2>
                        <p class="muted">Hanya wajah akun ini yang dapat berstatus PASS.</p>
                    </div>
                    <span class="badge blue">Camera</span>
                </div>
                <x-face-scanner id="test" compact status="Siap melakukan pengujian." />
            </div>

            <div class="card form-card">
                <form data-face-form action="{{ route('biometric-test.store') }}" method="POST" data-scanner-id="test">
                    @csrf
                    <label>
                        Test type
                        <select name="test_type">
                            <option value="distance">Distance / jarak</option>
                            <option value="lighting">Lighting / pencahayaan</option>
                            <option value="similarity">Similarity / kemiripan</option>
                        </select>
                    </label>
                    <label>
                        Condition
                        <input name="condition" required placeholder="Contoh: 50 cm atau redup">
                    </label>
                    <button class="primary-button full" type="submit" data-submit>Jalankan pengujian</button>
                </form>
                <div class="result-box" data-result><span class="eyebrow">Result</span><strong>Belum ada data</strong><small>Hasil akan muncul setelah scan.</small></div>
            </div>
        </div>
        <x-biometric-test-table :tests="$tests" />
    </section>
</x-layouts.app>
