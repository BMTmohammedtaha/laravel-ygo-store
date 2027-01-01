<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductBulkCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('products.bulk_create') ?? false;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'rows' => ['required', 'array', 'min:1', 'max:100'],
            'rows.*.printing_code' => ['required', 'string', 'max:50'],
            'rows.*.name' => ['nullable', 'string', 'max:255'],
            'rows.*.price' => ['required', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'rows.*.status' => ['required', Rule::in(ProductStatus::values())],
            'rows.*.quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'rows.*.image_url' => ['nullable', 'url', 'max:2048'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'rows.required' => 'At least one row is required.',
            'rows.min' => 'At least one row is required.',
            'rows.max' => 'No more than 100 rows may be created at once.',
            'rows.*.printing_code.required' => 'Row :index: printing code is required.',
            'rows.*.price.required' => 'Row :index: price is required.',
            'rows.*.status.required' => 'Row :index: status is required.',
            'rows.*.quantity.required' => 'Row :index: quantity is required.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'rows.*.printing_code' => 'printing code',
            'rows.*.price' => 'price',
            'rows.*.status' => 'status',
            'rows.*.quantity' => 'quantity',
            'rows.*.image_url' => 'image URL',
        ];
    }

    protected function prepareForValidation(): void
    {
        $rows = (array) $this->input('rows', []);
        $normalized = [];

        foreach ($rows as $index => $row) {
            $normalized[$index] = [
                'printing_code' => trim((string) ($row['printing_code'] ?? '')),
                'name' => trim((string) ($row['name'] ?? '')),
                'price' => trim((string) ($row['price'] ?? '')),
                'status' => trim((string) ($row['status'] ?? ProductStatus::Draft->value)),
                'quantity' => $row['quantity'] ?? 0,
                'image_url' => trim((string) ($row['image_url'] ?? '')),
            ];
        }

        $this->merge(['rows' => $normalized]);
    }
}
