<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApiToken extends Model
{
    protected $fillable = [
        'user_id',
        'token_hash',
        'name',
        'last_used_at',
        'expires_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeValid(Builder $query): Builder
    {
        return $query->whereNull('revoked_at')
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            });
    }

    public static function findByToken(string $token): ?self
    {
        $hash = hash('sha256', $token);

        return self::query()->where('token_hash', $hash)->valid()->first();
    }

    public static function createTokenForUser(User $user, ?string $name = null, ?\DateTimeInterface $expiresAt = null): string
    {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        self::query()->create([
            'user_id' => $user->id,
            'token_hash' => $hash,
            'name' => $name,
            'expires_at' => $expiresAt,
        ]);

        return $token;
    }

    public function revoke(): void
    {
        $this->update(['revoked_at' => now()]);
    }

    public function touchLastUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }
}
