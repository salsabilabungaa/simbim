<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\ApiTokenFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name',
    'token_prefix',
    'token_hash',
    'created_by',
    'is_active',
    'last_used_at',
    'expires_at',
    'revoked_at',
])]
#[Hidden(['token_hash'])]
class ApiToken extends Model
{
    /** @use HasFactory<ApiTokenFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Buat token API baru dan kembalikan model + token plain-text (ditampilkan sekali).
     *
     * @return array{apiToken: self, plainTextToken: string}
     */
    public static function generate(string $name, ?int $createdBy = null, ?CarbonInterface $expiresAt = null): array
    {
        $plainTextToken = 'simbim_'.bin2hex(random_bytes(28));

        $apiToken = self::query()->create([
            'name' => $name,
            'token_prefix' => substr($plainTextToken, 0, 15),
            'token_hash' => hash('sha256', $plainTextToken),
            'created_by' => $createdBy,
            'is_active' => true,
            'expires_at' => $expiresAt,
        ]);

        return [
            'apiToken' => $apiToken,
            'plainTextToken' => $plainTextToken,
        ];
    }

    /**
     * Cari token aktif yang cocok dengan token plain-text.
     */
    public static function findValidToken(string $plainTextToken): ?self
    {
        $hash = hash('sha256', $plainTextToken);

        $token = self::query()
            ->where('token_hash', $hash)
            ->first();

        if (! $token || ! hash_equals($token->token_hash, $hash) || ! $token->isUsable()) {
            return null;
        }

        return $token;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isUsable(): bool
    {
        return $this->is_active && $this->revoked_at === null && ! $this->isExpired();
    }

    public function revoke(): void
    {
        $this->forceFill([
            'is_active' => false,
            'revoked_at' => now(),
        ])->save();
    }

    public function markUsed(): void
    {
        $this->forceFill([
            'last_used_at' => now(),
        ])->saveQuietly();
    }
}
