<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BiometricTest extends Model
{
    protected $fillable = [
        'user_id',
        'test_type',
        'condition',
        'recognized',
        'similarity',
        'response_time_ms',
        'message',
    ];

    protected function casts(): array
    {
        return ['recognized' => 'boolean', 'similarity' => 'float'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
