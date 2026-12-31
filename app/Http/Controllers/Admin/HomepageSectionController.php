<?php

namespace App\Http\Controllers\Admin;

use App\Enums\HomepageSectionType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HomepageSectionRequest;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class HomepageSectionController extends Controller
{
    public function index(): Response
    {
        $sections = HomepageSection::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (HomepageSection $section): array => [
                'id' => $section->id,
                'type' => $section->type->value,
                'title' => $section->title,
                'subtitle' => $section->subtitle,
                'config' => $section->config ?? [],
                'sort_order' => $section->sort_order,
                'is_active' => $section->is_active,
            ])
            ->all();

        return Inertia::render('admin/homepage-sections/index', [
            'sections' => $sections,
            'types' => HomepageSectionType::options(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/homepage-sections/form', [
            'mode' => 'create',
            'section' => null,
            'selected_products' => [],
            'types' => HomepageSectionType::options(),
        ]);
    }

    public function store(HomepageSectionRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $section = HomepageSection::query()->create($request->sectionPayload());

        $activity->log('homepage_section.created', 'Homepage section created', $section, [
            'type' => $section->type->value,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Homepage section created.']);

        return to_route('admin.homepage-sections.index');
    }

    public function edit(HomepageSection $homepageSection): Response
    {
        $config = $homepageSection->config ?? [];
        $productIds = $homepageSection->type === HomepageSectionType::CustomProducts && is_array($config['product_ids'] ?? null)
            ? array_values(array_map('intval', $config['product_ids']))
            : [];

        $selectedProducts = [];
        if ($productIds !== []) {
            $byId = Product::query()
                ->whereIn('id', $productIds)
                ->get(['id', 'ulid', 'name', 'sku', 'status'])
                ->keyBy('id');

            foreach ($productIds as $id) {
                $product = $byId->get($id);
                if ($product !== null) {
                    $selectedProducts[] = [
                        'id' => $product->id,
                        'ulid' => $product->ulid,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'status' => $product->status->value,
                    ];
                }
            }
        }

        return Inertia::render('admin/homepage-sections/form', [
            'mode' => 'edit',
            'section' => [
                'id' => $homepageSection->id,
                'type' => $homepageSection->type->value,
                'title' => $homepageSection->title,
                'subtitle' => $homepageSection->subtitle,
                'config' => $config,
                'sort_order' => $homepageSection->sort_order,
                'is_active' => $homepageSection->is_active,
            ],
            'selected_products' => $selectedProducts,
            'types' => HomepageSectionType::options(),
        ]);
    }

    public function update(HomepageSectionRequest $request, HomepageSection $homepageSection, ActivityLogger $activity): RedirectResponse
    {
        $homepageSection->update($request->sectionPayload());

        $activity->log('homepage_section.updated', 'Homepage section updated', $homepageSection, [
            'type' => $homepageSection->type->value,
            'is_active' => $homepageSection->is_active,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Homepage section updated.']);

        return to_route('admin.homepage-sections.index');
    }

    public function destroy(HomepageSection $homepageSection, ActivityLogger $activity): RedirectResponse
    {
        $sectionId = $homepageSection->id;
        $homepageSection->delete();

        $activity->log('homepage_section.deleted', 'Homepage section deleted', null, [
            'section_id' => $sectionId,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Homepage section deleted.']);

        return to_route('admin.homepage-sections.index');
    }
}
