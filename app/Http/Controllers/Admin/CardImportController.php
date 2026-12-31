<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ImportCardsJob;
use App\Models\Import;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class CardImportController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/cards/import', ['imports' => Import::query()->where('type', 'cards')->latest()->paginate(20)]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt,json', 'max:20480']]);
        $file = $data['file'];
        $path = Storage::disk('local')->putFile('imports/cards', $file);
        $import = Import::query()->create(['user_id' => $request->user()->id, 'type' => 'cards', 'original_filename' => $file->getClientOriginalName(), 'stored_path' => $path, 'status' => 'pending']);
        ImportCardsJob::dispatch($import->id);

        return back()->with('success', 'Card import queued.');
    }
}
