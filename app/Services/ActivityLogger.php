<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /** @param array<string, mixed> $properties */
    public function log(string $event, ?string $description, ?Model $subject = null, array $properties = []): ActivityLog
    {
        $safeProperties = Arr::except($properties, ['password', 'password_confirmation', 'token', 'secret', 'api_key']);

        return ActivityLog::query()->create([
            'user_id' => Auth::id(),
            'event' => $event,
            'description' => $description,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id' => $subject?->getKey(),
            'properties' => array_slice($safeProperties, 0, 30, true),
            'ip_address' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 500),
        ]);
    }
}
