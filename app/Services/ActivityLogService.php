<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogService
{
    public function record(User $actor, string $action, ?Model $subject, string $description): ActivityLog
    {
        return ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'subject_type' => $subject?->getMorphClass() ?? 'library_settings',
            'subject_id' => $subject?->getKey(),
            'description' => $description,
        ]);
    }
}
