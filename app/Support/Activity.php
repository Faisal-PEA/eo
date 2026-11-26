<?php

namespace App\Support;

use App\Models\ActivityLog;

class Activity
{
    public static function record(string $action, ?string $description = null, mixed $subject = null, array $meta = []): void
    {
        try {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => $action,
                'subject_type' => $subject ? $subject::class : null,
                'subject_id' => $subject?->getKey(),
                'description' => $description,
                'meta' => $meta ?: null,
                'ip' => request()?->ip(),
            ]);
        } catch (\Throwable) {
            // Logging must never break the request.
        }
    }
}
