<?php

namespace App\Http\Responses\Concerns;

trait RedirectsToStorefront
{
    protected function redirectPathToStorefront(string $redirect): string
    {
        if (auth()->user()?->can('admin.access')) {
            return route('admin.dashboard');
        }

        return $redirect;
    }
}
