<?php

namespace App\Http\Controllers;

use App\Http\Requests\BiometricLoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\FaceEmbeddingService;
use App\Services\FaceRecognitionService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(
        RegisterRequest $request,
        FaceRecognitionService $faceService,
        FaceEmbeddingService $embeddingService,
    ): JsonResponse|RedirectResponse {
        $validated = $request->validated();
        $user = null;

        try {
            $result = $faceService->register($request->file('images'));

            if (! ($result['success'] ?? false) || empty($result['embedding'])) {
                throw new RuntimeException($result['message'] ?? 'Wajah tidak dapat didaftarkan.');
            }

            $duplicate = $embeddingService->closest(
                $result['embedding'],
                null,
            );

            if ($duplicate !== null && $duplicate['similarity'] >= config('services.face_api.threshold')) {
                throw ValidationException::withMessages([
                    'image' => sprintf(
                        'Wajah ini sudah terdaftar pada akun lain (similarity %.3f). Gunakan wajah yang berbeda.',
                        $duplicate['similarity'],
                    ),
                ]);
            }

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $embeddingService->save($user, $result['embedding']);
        } catch (\Throwable $exception) {
            $user?->delete();

            if ($exception instanceof ValidationException) {
                throw $exception;
            }

            throw ValidationException::withMessages(['image' => $exception->getMessage()]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Registrasi dan pendaftaran wajah berhasil.',
                'redirect' => route('dashboard'),
            ]);
        }

        return redirect()->route('dashboard')->with('success', 'Registrasi dan pendaftaran wajah berhasil.');
    }

    public function biometricLogin(
        BiometricLoginRequest $request,
        FaceRecognitionService $faceService,
        FaceEmbeddingService $embeddingService,
    ): JsonResponse|RedirectResponse {
        $candidates = $embeddingService->candidates();

        if ($candidates === []) {
            throw ValidationException::withMessages(['image' => 'Belum ada wajah yang terdaftar.']);
        }

        try {
            $liveness = $faceService->checkLiveness($request->file('images'));

            if (! ($liveness['liveness'] ?? false)) {
                return response()->json([
                    'message' => $liveness['message'] ?? 'Mulut terbuka tidak terdeteksi. Silakan coba lagi.',
                ], 422);
            }

            $images = $request->file('images');
            $result = $faceService->recognize(
                $images[array_key_last($images)],
                $candidates,
            );
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 503);
        }

        $user = ($result['recognized'] ?? false)
            ? User::find($result['user_id'] ?? null)
            : null;

        if ($user) {
            Auth::login($user);
            $request->session()->regenerate();
            $request->session()->put('last_biometric_verification', Carbon::now()->toIso8601String());

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Face Recognition berhasil. Identitas terverifikasi.',
                    'redirect' => route('dashboard'),
                    'similarity' => $result['similarity'] ?? null,
                    'distance' => $result['distance'] ?? null,
                ]);
            }

            return redirect()->route('dashboard')->with('success', 'Face Recognition berhasil. Identitas terverifikasi.');
        }

        return response()->json([
            'message' => $result['message'] ?? 'Wajah tidak dikenali. Silakan coba lagi.',
            'similarity' => $result['similarity'] ?? null,
            'distance' => $result['distance'] ?? null,
        ], 422);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
