<?php

namespace Database\Seeders;

use App\Enums\HomepageSectionType;
use App\Models\HomepageSection;
use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            'about' => ['About us', 'We are a community-focused Yu-Gi-Oh! singles and accessories store. Browse our catalog to find cards, decks, sealed products, and supplies for your next duel.'],
            'faq' => ['Frequently asked questions', "How do I find a card? Use search by card name, set code, card number, or product name.\n\nHow are card conditions described? Each single listing includes its condition. Product availability reflects current inventory.\n\nNeed help with an order? Send us a message through the contact form and include your order details."],
            'shipping-policy' => ['Shipping policy', "**Draft policy — store owner review required before relying on this page.**\n\nAdd your shipping methods, delivery regions, processing times, fees, and tracking information here before publishing this policy."],
            'return-policy' => ['Returns policy', "**Draft policy — store owner and legal review required before relying on this page.**\n\nAdd your return window, item eligibility, return process, and refund timing here before publishing this policy."],
            'privacy-policy' => ['Privacy policy', "**Draft policy — legal review required before relying on this page.**\n\nDescribe the personal information collected, its use, retention, sharing, security, and customer rights before publishing this policy."],
            'terms' => ['Terms of service', "**Draft terms — legal review required before relying on this page.**\n\nAdd the terms governing purchases, pricing, availability, account use, liability, and dispute handling before publishing."],
        ];

        foreach ($pages as $slug => [$title, $body]) {
            Page::query()->firstOrCreate(['slug' => $slug], [
                'title' => $title,
                'body' => $body,
                'excerpt' => $slug === 'about' ? 'Cards and accessories for your next duel.' : null,
                'meta_title' => $title,
                'meta_description' => $slug === 'about' ? 'Explore cards, decks, sealed products, and accessories.' : $title,
                'is_published' => true,
                'published_at' => Carbon::now(),
            ]);
        }

        foreach ([
            HomepageSectionType::CategoryNav,
            HomepageSectionType::FeaturedProducts,
            HomepageSectionType::NewArrivals,
            HomepageSectionType::PopularCards,
            HomepageSectionType::FeaturedSets,
            HomepageSectionType::SealedPromotions,
            HomepageSectionType::Accessories,
        ] as $order => $type) {
            HomepageSection::query()->firstOrCreate(['type' => $type], [
                'title' => str($type->value)->replace('_', ' ')->title()->toString(),
                'sort_order' => $order,
                'is_active' => true,
            ]);
        }
    }
}
