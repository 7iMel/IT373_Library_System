<?php

namespace App\Support;

use App\Models\ActivityLog;

class ActivityLogger
{
    public static function record(string $action, string $description, ?object $subject = null): void
    {
        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
        ]);
    }
}
