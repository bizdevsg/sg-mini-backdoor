<?php

namespace App\Support;

use App\Models\SystemActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Throwable;

class SystemActivityLogger
{
    /**
     * Catat aktivitas ke file log harian. Kegagalan menulis log tidak boleh
     * menggagalkan request pengguna, jadi hanya dilaporkan ke log error Laravel.
     *
     * @param  array<string, mixed>  $context
     */
    public function log(
        string $category,
        string $event,
        string $description,
        ?string $subject = null,
        ?User $user = null,
        ?Request $request = null,
        array $context = [],
    ): void {
        try {
            SystemActivityLog::create([
                'user_id' => $user?->id,
                'user_name' => $user?->name,
                'user_email' => $user?->email,
                'category' => $category,
                'subject' => $subject,
                'event' => $event,
                'description' => $description,
                'context' => $context,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }
}
