<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

#[Fillable(['ip_address', 'reason', 'source', 'expires_at', 'created_by'])]
class BlockedIp extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_AUTO = 'auto';

    private const CACHE_KEY = 'blocked-ips:active';

    private const CACHE_TTL_SECONDS = 60;

    protected static function booted(): void
    {
        $forget = static fn () => Cache::forget(self::CACHE_KEY);

        static::saved($forget);
        static::deleted($forget);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @param  Builder<BlockedIp>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where(function (Builder $builder) {
            $builder->whereNull('expires_at')->orWhere('expires_at', '>', now());
        });
    }

    public function isActive(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    /**
     * Daftar IP aktif di-cache pendek supaya tiap request API tidak query DB.
     * Cache dibuang otomatis saat data berubah; kedaluwarsa terlambat maksimal 60 detik.
     */
    public static function isBlocked(?string $ip): bool
    {
        if ($ip === null || $ip === '') {
            return false;
        }

        $activeIps = Cache::remember(
            self::CACHE_KEY,
            self::CACHE_TTL_SECONDS,
            fn (): array => static::query()->active()->pluck('ip_address')->all(),
        );

        return in_array($ip, $activeIps, true);
    }

    public static function block(
        string $ip,
        ?string $reason = null,
        string $source = self::SOURCE_MANUAL,
        ?\DateTimeInterface $expiresAt = null,
        ?int $createdBy = null,
    ): self {
        return static::query()->updateOrCreate(
            ['ip_address' => $ip],
            [
                'reason' => $reason,
                'source' => $source,
                'expires_at' => $expiresAt,
                'created_by' => $createdBy,
            ],
        );
    }
}
