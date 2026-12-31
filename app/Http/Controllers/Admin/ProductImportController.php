<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\ImportProductsJob;
use App\Models\Import;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductImportController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/products/import', [
            'imports' => Import::query()->where('type', 'products')->when(! $request->user()->isAdmin(), fn ($query) => $query->where('user_id', $request->user()->id))->latest()->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:20480']]);
        $file = $data['file'];
        $path = Storage::disk('local')->putFile('imports/products', $file);
        $import = Import::query()->create([
            'user_id' => $request->user()->id,
            'type' => 'products',
            'original_filename' => $file->getClientOriginalName(),
            'stored_path' => $path,
            'status' => 'pending',
        ]);
        ImportProductsJob::dispatch($import->id);

        return back()->with('success', 'Product import queued.');
    }
}
