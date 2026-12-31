<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Import;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ImportController extends Controller
{
    public function index(): InertiaResponse
    {
        return Inertia::render('admin/imports/index', ['imports' => Import::query()->with('user')->latest()->paginate(25)]);
    }

    public function errors(Import $import): StreamedResponse
    {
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
