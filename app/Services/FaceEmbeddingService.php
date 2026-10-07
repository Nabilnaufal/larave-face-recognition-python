<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Crypt;

class FaceEmbeddingService
{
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
}
