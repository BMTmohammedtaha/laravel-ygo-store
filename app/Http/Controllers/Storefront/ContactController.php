<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Notifications\ContactMessageReceived;
use App\Services\Content\StoreSettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function show(Request $request): Response
    {
        return Inertia::render('storefront/contact', ['defaults' => ['name' => optional($request->user())->name ?? '', 'email' => optional($request->user())->email ?? ''], 'meta' => ['title' => 'Contact us', 'description' => 'Get in touch with '.config('app.name').'.']]);
    }

    public function store(Request $request, StoreSettingService $settings): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255'],
            'subject' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:10000'],
            'website' => ['nullable', 'string', 'max:255'],
        ]);
        if (filled($data['website'] ?? null)) {
            return back()->with('success', 'Thanks. Your message has been received.');
        }
        unset($data['website']);
        $message = ContactMessage::query()->create([...$data, 'user_id' => $request->user()?->id]);
        $recipient = $settings->get('store.contact_recipient') ?: $settings->get('store.email') ?: config('mail.from.address');
        if (is_string($recipient) && filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $recipient)->notify(new ContactMessageReceived($message));
        }

        return back()->with('success', 'Thanks. Your message has been received.');
    }
}
