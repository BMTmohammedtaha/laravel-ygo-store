<?php

namespace App\Enums;

use App\Enums\Concerns\HasEnumOptions;

enum HomepageSectionType: string
{
    use HasEnumOptions;

    case FeaturedProducts = 'featured_products';
    case NewArrivals = 'new_arrivals';
    case PopularCards = 'popular_cards';
    case FeaturedSets = 'featured_sets';
    case SealedPromotions = 'sealed_promotions';
    case Accessories = 'accessories';
    case CategoryNav = 'category_nav';
    case CustomProducts = 'custom_products';
    case BestSellers = 'best_sellers';
}
