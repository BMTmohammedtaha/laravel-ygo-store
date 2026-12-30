<?php

namespace App\Http\Responses;

use App\Http\Responses\Concerns\RedirectsToStorefront;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Responses\RedirectAsIntended as FortifyRedirectAsIntended;
use Symfony\Component\HttpFoundation\Response;

class RedirectAsIntended extends FortifyRedirectAsIntended
{
    use RedirectsToStorefront;

    public function toResponse($request): Response
    {
        return redirect()->intended($this->redirectPathToStorefront(Fortify::redirects($this->name)));
    }
}
