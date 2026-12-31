<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = [
            'event' => $this->queryString($request, 'event'),
            'user_id' => $this->queryString($request, 'user_id'),
            'subject_type' => $this->queryString($request, 'subject_type'),
            'from' => $this->queryString($request, 'from'),
            'to' => $this->queryString($request, 'to'),
            'q' => $this->queryString($request, 'q'),
        ];

        $query = ActivityLog::query()
            ->with('user:id,name,email')
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if ($filters['event'] !== null) {
            $query->where('event', $filters['event']);
        }

        if ($filters['user_id'] !== null && ctype_digit($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if ($filters['subject_type'] !== null) {
            $query->where('subject_type', $filters['subject_type']);
        }

        if ($filters['from'] !== null) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if ($filters['to'] !== null) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        if ($filters['q'] !== null) {
            $like = '%'.$filters['q'].'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('event', 'like', $like)
                    ->orWhere('description', 'like', $like);
            });
        }

        $logs = $query->paginate(30)->withQueryString()->through(fn (ActivityLog $log): array => [
            'id' => $log->id,
            'event' => $log->event,
            'description' => $log->description,
            'subject_type' => $log->subject_type,
            'subject_label' => $log->subject_type !== null ? class_basename($log->subject_type) : null,
            'subject_id' => $log->subject_id,
            'properties' => $log->properties,
            'ip_address' => $log->ip_address,
            'user' => $log->user === null ? null : [
                'id' => $log->user->id,
                'name' => $log->user->name,
                'email' => $log->user->email,
            ],
            'created_at' => $log->created_at->toIso8601String(),
        ]);

        $events = ActivityLog::query()->distinct()->orderBy('event')->pluck('event')->values()->all();
        $subjectTypes = ActivityLog::query()
            ->whereNotNull('subject_type')
            ->distinct()
            ->orderBy('subject_type')
            ->pluck('subject_type')
            ->map(fn (string $type): array => ['value' => $type, 'label' => class_basename($type)])
            ->values()
            ->all();

        $userIds = ActivityLog::query()->whereNotNull('user_id')->distinct()->pluck('user_id')->all();
        $users = $userIds === []
            ? []
            : User::query()->whereIn('id', $userIds)->orderBy('name')->get(['id', 'name', 'email'])->all();

        return Inertia::render('admin/activity-logs/index', [
            'logs' => $logs,
            'filters' => $filters,
            'events' => $events,
            'subject_types' => $subjectTypes,
            'users' => $users,
        ]);
    }

    private function queryString(Request $request, string $key): ?string
    {
        $value = $request->query($key);

        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
