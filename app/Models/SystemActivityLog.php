<?php

namespace App\Models;

use App\Support\SystemActivityLogQuery;
use App\Support\SystemActivityLogStore;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Satu entri System Log. Disimpan sebagai file harian (bukan tabel database);
 * lihat SystemActivityLogStore.
 */
class SystemActivityLog
{
    /**
     * @param  array<string, mixed>  $context
     * @param  object{id: ?int, name: ?string, email: ?string}|null  $user
     */
    public function __construct(
        public readonly string $id,
        public readonly ?int $user_id,
        public readonly string $category,
        public readonly ?string $subject,
        public readonly string $event,
        public readonly string $description,
        public readonly array $context,
        public readonly ?string $ip_address,
        public readonly ?string $user_agent,
        public readonly Carbon $created_at,
        public readonly ?object $user = null,
    ) {}

    public static function query(): SystemActivityLogQuery
    {
        return new SystemActivityLogQuery(app(SystemActivityLogStore::class));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function create(array $attributes): self
    {
        $userId = $attributes['user_id'] ?? null;
        $user = $userId && ! isset($attributes['user_name']) ? User::query()->find($userId, ['id', 'name', 'email']) : null;
        $createdAt = isset($attributes['created_at']) ? Carbon::parse($attributes['created_at']) : now();

        $record = [
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'user_name' => $attributes['user_name'] ?? $user?->name,
            'user_email' => $attributes['user_email'] ?? $user?->email,
            'category' => $attributes['category'],
            'subject' => $attributes['subject'] ?? null,
            'event' => $attributes['event'],
            'description' => $attributes['description'],
            'context' => $attributes['context'] ?? [],
            'ip_address' => $attributes['ip_address'] ?? null,
            'user_agent' => $attributes['user_agent'] ?? null,
            'created_at' => $createdAt->toIso8601String(),
        ];

        app(SystemActivityLogStore::class)->append($record);

        return self::fromRow($record);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function fromRow(array $row): self
    {
        $hasUser = ! empty($row['user_name']) || ! empty($row['user_email']);

        return new self(
            id: (string) ($row['id'] ?? ''),
            user_id: isset($row['user_id']) ? (int) $row['user_id'] : null,
            category: (string) ($row['category'] ?? ''),
            subject: $row['subject'] ?? null,
            event: (string) ($row['event'] ?? ''),
            description: (string) ($row['description'] ?? ''),
            context: is_array($row['context'] ?? null) ? $row['context'] : [],
            ip_address: $row['ip_address'] ?? null,
            user_agent: $row['user_agent'] ?? null,
            created_at: Carbon::parse($row['created_at']),
            user: $hasUser ? (object) [
                'id' => $row['user_id'] ?? null,
                'name' => $row['user_name'] ?? null,
                'email' => $row['user_email'] ?? null,
            ] : null,
        );
    }
}
