<?php

namespace App\Http\Responses\Concerns;

trait RedirectsToStorefront
{
    protected function redirectPathToStorefront(string $redirect): string
    {
        return $redirect;
    }
}
