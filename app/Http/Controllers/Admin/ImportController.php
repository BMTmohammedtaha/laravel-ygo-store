<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Import;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        return Inertia::render('admin/imports/index', ['imports' => Import::query()->with('user')->when(! $request->user()->isAdmin(), fn ($query) => $query->where('user_id', $request->user()->id))->latest()->paginate(25)]);
    }

    public function errors(Request $request, Import $import): StreamedResponse
    {
        abort_unless($request->user()->isAdmin() || (int) $import->user_id === (int) $request->user()->id, 404);

        return response()->streamDownload(function () use ($import): void {
            $stream = fopen('php://output', 'w');
            if (! is_resource($stream)) {
                return;
            }
            fputcsv($stream, ['row', 'message']);
            foreach (is_array($import->errors) ? $import->errors : [] as $error) {
                fputcsv($stream, [$error['row'] ?? '', $error['message'] ?? '']);
            }
            fclose($stream);
        }, 'import-errors-'.$import->ulid.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
