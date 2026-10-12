<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class FaceRecognitionService
{
    public function register(array $images): array
    {
        $liveness = $this->checkLiveness($images);
        if (! ($liveness['liveness'] ?? false)) {
            throw new RuntimeException($liveness['message'] ?? 'Mulut terbuka tidak terdeteksi. Silakan coba lagi.');
        }

        return array_merge($liveness, $this->postImage('/face/register', $images[array_key_last($images)], []));
    }

    public function checkLiveness(array $images): array
    {
        return $this->postImages('/face/liveness', $images);
    }

    public function recognize(UploadedFile $image, array $candidates): array
    {
        return $this->postImage('/face/recognize', $image, [
            'face_embeddings' => json_encode($candidates, JSON_THROW_ON_ERROR),
            'threshold' => (string) config('services.face_api.threshold'),
        ]);
    }

    private function postImage(string $endpoint, UploadedFile $image, array $data): array
    {
        try {
            $response = Http::acceptJson()
                ->withHeaders(['X-Face-API-Key' => config('services.face_api.token')])
                ->timeout(config('services.face_api.timeout'))
                ->attach('image', $image->get(), $image->getClientOriginalName() ?: 'camera.jpg')
                ->post(rtrim(config('services.face_api.url'), '/').$endpoint, $data);
        } catch (\Throwable $exception) {
            Log::warning('Face Recognition service request failed', ['message' => $exception->getMessage()]);
            throw new RuntimeException('Face Recognition Service tidak tersedia. Pastikan FastAPI sedang berjalan.');
        }

        if ($response->failed()) {
            Log::warning('Face Recognition service returned an error', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);

            $message = $response->json('detail') ?: 'Face Recognition gagal memproses gambar.';
            throw new RuntimeException($message);
        }

        return $response->json();
    }

    private function postImages(string $endpoint, array $images): array
    {
        try {
            $request = Http::acceptJson()
                ->withHeaders(['X-Face-API-Key' => config('services.face_api.token')])
                ->timeout(config('services.face_api.timeout'));

            foreach ($images as $index => $image) {
                // FastAPI receives repeated `images` multipart fields (without PHP's [] suffix).
                $request = $request->attach('images', $image->get(), $image->getClientOriginalName() ?: "camera-{$index}.jpg");
            }

            $response = $request->post(rtrim(config('services.face_api.url'), '/').$endpoint);
        } catch (\Throwable $exception) {
            Log::warning('Face Recognition liveness request failed', ['message' => $exception->getMessage()]);
            throw new RuntimeException('Face Recognition Service tidak tersedia. Pastikan FastAPI sedang berjalan.');
        }

        if ($response->failed()) {
            Log::warning('Face Recognition liveness service returned an error', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            throw new RuntimeException($response->json('detail') ?: 'Liveness scan gagal diproses.');
        }

        return $response->json();
    }
}
