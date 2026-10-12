<div class="card table-card">
    <div class="card-heading">
        <div>
            <p class="eyebrow">Recorded evidence</p>
            <h2>Riwayat pengujian</h2>
        </div>
        <div class="table-actions">
            <a class="secondary-button" href="{{ route('biometric-test.export') }}">↓ Export CSV</a>
            <span class="muted">{{ $tests->count() }} record</span>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Tipe</th>
                    <th>Kondisi</th>
                    <th>Similarity</th>
                    <th>Response</th>
                    <th>Status / error</th>
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tests as $test)
                    <tr>
                        <td>{{ $test->created_at->format('d/m/Y H:i \\W\\I\\B') }}</td>
                        <td>{{ ucfirst($test->test_type) }}</td>
                        <td>{{ $test->condition }}</td>
                        <td>{{ $test->similarity !== null ? number_format($test->similarity, 3) : '—' }}</td>
                        <td>{{ $test->response_time_ms }} ms</td>
                        <td>
                            <span class="result {{ $test->recognized ? 'pass' : 'fail' }}">
                                {{ $test->recognized ? 'PASS' : 'FAIL' }}
                            </span>
                            @if (!$test->recognized && $test->message)
                                <small class="table-error" title="{{ $test->message }}">
                                    {{ \Illuminate\Support\Str::limit($test->message, 42) }}
                                </small>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('biometric-test.destroy', $test) }}" onsubmit="return confirm('Hapus record pengujian ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="delete-button" type="submit" aria-label="Hapus record">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="empty">Belum ada pengujian.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
