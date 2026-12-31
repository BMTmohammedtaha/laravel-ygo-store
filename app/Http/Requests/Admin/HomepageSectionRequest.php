<?php

namespace App\Http\Requests\Admin;

use App\Enums\HomepageSectionType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HomepageSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('marketing.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['title', 'subtitle'] as $nullable) {
            if ($this->input($nullable) === '') {
                $this->merge([$nullable => null]);
            }
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $type = $this->input('type');
        $isCustom = $type === HomepageSectionType::CustomProducts->value;

        return [
            'type' => ['required', Rule::enum(HomepageSectionType::class)],
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
            'config' => [
                'nullable',
                'array',
                function (string $attribute, mixed $value, Closure $fail) use ($isCustom): void {
                    if (! is_array($value)) {
                        return;
                    }

                    $allowed = $isCustom ? ['product_ids'] : ['limit'];
                    $unknown = array_diff(array_keys($value), $allowed);

                    if ($unknown !== []) {
                        $fail('Unknown config keys for this section type: '.implode(', ', $unknown).'.');
                    }
                },
            ],
            'config.limit' => $isCustom
                ? ['prohibited']
                : ['nullable', 'integer', 'between:1,24'],
            'config.product_ids' => $isCustom
                ? ['required', 'array', 'min:1', 'max:24']
                : ['prohibited'],
            'config.product_ids.*' => $isCustom
                ? ['integer', 'exists:products,id']
                : ['prohibited'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function sectionPayload(): array
    {
        $data = $this->validated();
        $type = HomepageSectionType::from((string) $data['type']);
        $rawConfig = is_array($data['config'] ?? null) ? $data['config'] : [];

        if ($type === HomepageSectionType::CustomProducts) {
            $productIds = [];
            foreach ($rawConfig['product_ids'] ?? [] as $id) {
                $intId = (int) $id;
                if (! in_array($intId, $productIds, true)) {
                    $productIds[] = $intId;
                }
            }
            $config = ['product_ids' => $productIds];
        } else {
            $config = [];
            if (isset($rawConfig['limit']) && $rawConfig['limit'] !== '') {
                $config['limit'] = (int) $rawConfig['limit'];
            }
        }

        return [
            'type' => $type,
            'title' => $data['title'] ?? null,
            'subtitle' => $data['subtitle'] ?? null,
            'sort_order' => (int) $data['sort_order'],
            'is_active' => (bool) $data['is_active'],
            'config' => $config,
        ];
    }
}
