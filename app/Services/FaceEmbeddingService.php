<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;

class FaceEmbeddingService
{
    /**
     * Find the closest already-enrolled face using the same score formula as
     * the FastAPI recognition service.
     *
     * @return array{user: User, similarity: float}|null
     */
    public function closest(array $embedding, ?int $exceptUserId = null): ?array
    {
        $best = null;

        User::query()
            ->whereNotNull('face_embedding')
            ->when($exceptUserId !== null, fn ($query) => $query->whereKeyNot($exceptUserId))
            ->get()
            ->each(function (User $user) use (&$best, $embedding): void {
                try {
                    $similarity = $this->similarity($embedding, $this->read($user));
                } catch (\Throwable) {
                    return;
                }

                if ($best === null || $similarity > $best['similarity']) {
                    $best = [
                        'user' => $user,
                        'similarity' => $similarity,
                    ];
                }
            });

        return $best;
    }

    public function save(User $user, array $embedding): void
    {
        $user->forceFill([
            'face_embedding' => Crypt::encryptString(json_encode($embedding, JSON_THROW_ON_ERROR)),
            'face_registered_at' => now(),
        ])->save();
    }

    /**
     * @return array<int, array{user_id: int, embedding: mixed}>
     */
    public function candidates(): array
    {
        return User::query()
            ->whereNotNull('face_embedding')
            ->get()
            ->map(function (User $user): ?array {
                try {
                    return [
                        'user_id' => $user->id,
                        'embedding' => $this->read($user),
                    ];
                } catch (\Throwable) {
                    return null;
                }
            })
            ->filter()
            ->values()
            ->all();
    }

    public function read(User $user): mixed
    {
        return json_decode(
            Crypt::decryptString($user->face_embedding),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );
    }

    private function similarity(array $probe, mixed $candidate): float
    {
        if (! is_array($candidate) || count($probe) !== count($candidate) || $probe === []) {
            throw new \InvalidArgumentException('Embedding tidak valid.');
        }

        $squaredDistance = 0.0;

        foreach ($probe as $index => $value) {
            if (! is_numeric($value) || ! isset($candidate[$index]) || ! is_numeric($candidate[$index])) {
                throw new \InvalidArgumentException('Embedding tidak valid.');
            }

            $difference = (float) $value - (float) $candidate[$index];
            $squaredDistance += $difference * $difference;
        }

        return round(1.0 / (1.0 + sqrt($squaredDistance)), 5);
    }
}
