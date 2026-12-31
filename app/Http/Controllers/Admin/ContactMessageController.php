<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContactMessageStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ContactMessageController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $this->queryString($request, 'status');
        $search = $this->queryString($request, 'q');

        $query = ContactMessage::query()->latest('created_at')->latest('id');

        if ($status !== null && ContactMessageStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($search !== null) {
            $like = '%'.$search.'%';
            $query->where(function (Builder $builder) use ($like): void {
                $builder->where('name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('subject', 'like', $like);
            });
        }

        $messages = $query->paginate(20)->withQueryString()->through(fn (ContactMessage $message): array => [
            'id' => $message->id,
            'name' => $message->name,
            'email' => $message->email,
            'subject' => $message->subject,
            'status' => $message->status->value,
            'read_at' => $message->read_at?->toIso8601String(),
            'created_at' => $message->created_at?->toIso8601String(),
        ]);

        return Inertia::render('admin/contact-messages/index', [
            'messages' => $messages,
            'unread_count' => ContactMessage::query()->where('status', ContactMessageStatus::New->value)->count(),
            'filters' => [
                'status' => $status,
                'q' => $search,
            ],
            'statuses' => ContactMessageStatus::options(),
        ]);
    }

    public function show(ContactMessage $contactMessage): Response
    {
        $contactMessage->load('user:id,name,email');

        return Inertia::render('admin/contact-messages/show', [
            'message' => [
                'id' => $contactMessage->id,
                'name' => $contactMessage->name,
                'email' => $contactMessage->email,
                'subject' => $contactMessage->subject,
                'message' => $contactMessage->message,
                'status' => $contactMessage->status->value,
                'read_at' => $contactMessage->read_at?->toIso8601String(),
                'created_at' => $contactMessage->created_at?->toIso8601String(),
                'user' => $contactMessage->user === null ? null : [
                    'id' => $contactMessage->user->id,
                    'name' => $contactMessage->user->name,
                    'email' => $contactMessage->user->email,
                ],
            ],
        ]);
    }

    public function read(ContactMessage $contactMessage, ActivityLogger $activity): RedirectResponse
    {
        if ($contactMessage->status === ContactMessageStatus::New) {
            $contactMessage->update([
                'status' => ContactMessageStatus::Read,
                'read_at' => $contactMessage->read_at ?? now(),
            ]);

            $activity->log('contact_message.read', 'Contact message marked as read', $contactMessage);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Message marked as read.']);

        return back();
    }

    public function update(Request $request, ContactMessage $contactMessage, ActivityLogger $activity): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in([ContactMessageStatus::Read->value, ContactMessageStatus::Replied->value])],
        ]);

        $newStatus = ContactMessageStatus::from((string) $validated['status']);

        $contactMessage->update([
            'status' => $newStatus,
            'read_at' => $contactMessage->read_at ?? now(),
        ]);

        $activity->log('contact_message.status_updated', 'Contact message marked as '.$newStatus->value, $contactMessage, [
            'status' => $newStatus->value,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Message status updated.']);

        return back();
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
