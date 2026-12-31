<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum BannerPlacement: string
{
    use HasEnumOptions;

    case HomeHero = 'home_hero';
    case HomePromo = 'home_promo';
    case Category = 'category';
    case Sidebar = 'sidebar';
}
