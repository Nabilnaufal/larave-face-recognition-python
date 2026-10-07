<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBiometricTestRequest;
use App\Models\BiometricTest;
use App\Services\FaceEmbeddingService;
use App\Services\FaceRecognitionService;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use RuntimeException;

class BiometricTestController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('biometric-test', [
            'tests' => BiometricTest::query()->where('user_id', $user->id)->latest()->limit(50)->get(),
            'threshold' => Config::get('services.face_api.threshold'),
            'user' => $user,
        ]);
    }

    public function export(Request $request)
    {
        $tests = BiometricTest::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($tests): void {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['timestamp', 'test_type', 'condition', 'recognized', 'similarity', 'response_time_ms', 'message']);

            foreach ($tests as $test) {
                fputcsv($handle, [
                    $test->created_at?->toIso8601String(),
                    $test->test_type,
                    $test->condition,
                    $test->recognized ? 'PASS' : 'FAIL',
                    $test->similarity,
                    $test->response_time_ms,
                    $test->message,
                ]);
            }

            fclose($handle);
        }, 'biometric-tests-'.Carbon::now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function destroy(Request $request, BiometricTest $test)
    {
        if ((int) $test->user_id !== (int) $request->user()->id) {
            throw new AuthorizationException('Anda tidak memiliki akses ke record ini.');
        }

        $test->delete();

        return redirect()->back()->with('success', 'Record pengujian berhasil dihapus.');
    }

    public function store(
        StoreBiometricTestRequest $request,
        FaceRecognitionService $faceService,
        FaceEmbeddingService $embeddingService,
    ) {
        $validated = $request->validated();

        $startedAt = microtime(true);
        $user = $request->user();
        $result = [];

        try {
            $embedding = $embeddingService->read($user);
            $liveness = $faceService->checkLiveness($request->file('images'));
            if (! ($liveness['liveness'] ?? false)) {
                $message = $liveness['message'] ?? 'Kedipan mata tidak terdeteksi.';
                self::recordFailure($user->id, $validated, $message, $startedAt);

                return response()->json(['message' => $message], 422);
            }
            $images = $request->file('images');
            $result = $faceService->recognize($images[array_key_last($images)], [['user_id' => $user->id, 'embedding' => $embedding]]);
        } catch (RuntimeException $exception) {
            self::recordFailure($user->id, $validated, $exception->getMessage(), $startedAt);

            return response()->json(['message' => $exception->getMessage()], 503);
        } catch (\Throwable) {
            self::recordFailure($user->id, $validated, 'Embedding pengguna tidak dapat dibaca.', $startedAt);

            return response()->json(['message' => 'Embedding pengguna tidak dapat dibaca.'], 422);
        }

        $test = self::recordTest($user->id, $validated, [
            'recognized' => (bool) ($result['recognized'] ?? false),
            'similarity' => $result['similarity'] ?? null,
            'message' => $result['message'] ?? null,
        ], $startedAt);
        $recognized = $test->recognized;

        return response()->json([
            'message' => $result['message'] ?? ($recognized ? 'PASS' : 'FAIL'),
            'recognized' => $recognized,
            'similarity' => $result['similarity'] ?? null,
            'threshold' => Config::get('services.face_api.threshold'),
            'response_time_ms' => $test->response_time_ms,
        ]);
    }

    private static function recordFailure(int $userId, array $validated, string $message, float $startedAt): void
    {
        self::recordTest($userId, $validated, [
            'recognized' => false,
            'similarity' => null,
            'message' => $message,
        ], $startedAt);
    }

    private static function recordTest(int $userId, array $validated, array $result, float $startedAt): BiometricTest
    {
        return BiometricTest::create([
            'user_id' => $userId,
            'test_type' => $validated['test_type'],
            'condition' => $validated['condition'],
            'recognized' => $result['recognized'],
            'similarity' => $result['similarity'],
            'response_time_ms' => (int) round((microtime(true) - $startedAt) * 1000),
            'message' => $result['message'],
        ]);
    }
}
