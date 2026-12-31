<?php

namespace App\Http\Requests\Admin;

use App\Enums\BannerPlacement;
use App\Models\Banner;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('marketing.manage') ?? false;
    }

    protected function prepareForValidation(): void
    {
        foreach (['title', 'subtitle', 'link_url', 'link_label', 'starts_at', 'ends_at'] as $nullable) {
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
        /** @var Banner|null $banner */
        $banner = $this->route('banner');
        $hasStartsAt = filled($this->input('starts_at'));

        return [
            'title' => ['nullable', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'image' => [
                $banner === null ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'link_url' => [
                'nullable',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    if (! is_string($value)) {
                        $fail('Enter a valid URL or internal path.');

                        return;
                    }

                    $url = trim($value);

                    if (str_starts_with($url, '/')) {
                        if (str_starts_with($url, '//') || preg_match('/[\s\x00-\x1f]/', $url) === 1) {
                            $fail('Enter a valid internal path starting with a single /.');
                        }

                        return;
                    }

                    $scheme = parse_url($url, PHP_URL_SCHEME);
                    if (
                        ! is_string($scheme)
                        || ! in_array(strtolower($scheme), ['http', 'https'], true)
                        || filter_var($url, FILTER_VALIDATE_URL) === false
                    ) {
                        $fail('Link URL must start with http://, https://, or /.');
                    }
                },
            ],
            'link_label' => ['nullable', 'string', 'max:255'],
            'placement' => ['required', Rule::enum(BannerPlacement::class)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:65535'],
            'is_active' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => $hasStartsAt ? ['nullable', 'date', 'after:starts_at'] : ['nullable', 'date'],
        ];
    }
}
