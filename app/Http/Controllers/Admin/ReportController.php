<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): Response
    {
        $section = $request->query('section');
        $section = is_string($section) && in_array($section, ['sales', 'products', 'inventory'], true)
            ? $section
            : 'sales';

        $daysRaw = $request->query('days', 30);
        $days = is_numeric($daysRaw) && in_array((int) $daysRaw, [7, 30, 90], true)
            ? (int) $daysRaw
            : 30;

        $inventoryFilters = [
            'type' => $this->queryString($request, 'type'),
            'product' => $this->queryString($request, 'product'),
            'from' => $this->queryString($request, 'from'),
            'to' => $this->queryString($request, 'to'),
        ];

        return Inertia::render('admin/reports/index', [
            'section' => $section,
            'sales' => $section === 'sales' ? $reports->salesReport($days) : null,
            'products' => $section === 'products' ? $reports->productsReport() : null,
            'inventory' => $section === 'inventory' ? $reports->inventoryReport($inventoryFilters) : null,
            'filters' => [
                'section' => $section,
                'days' => $days,
                ...$inventoryFilters,
            ],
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
