<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'token_hash',
        'name',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function findByToken(string $token): ?self
    {
        $hash = hash('sha256', $token);

        return self::query()->where('token_hash', $hash)->first();
    }

    public static function createTokenForUser(User $user, ?string $name = null): string
    {
        self::query()->where('user_id', $user->id)->delete();

        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        self::query()->create([
            'user_id' => $user->id,
            'token_hash' => $hash,
            'name' => $name,
        ]);

        return $token;
    }

    public function touchLastUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}
