<?php

namespace App\Console\Commands;

use App\Enums\ProductStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PromotePreReleaseProducts extends Command
{
    protected $signature = 'products:promote-pre-release';

    protected $description = 'Activate pre-release products whose release date has arrived.';

    public function handle(): int
    {
        $count = DB::table('products')
            ->where('status', ProductStatus::PreRelease->value)
            ->whereNotNull('release_date')
            ->whereDate('release_date', '<=', now()->toDateString())
            ->update(['status' => ProductStatus::Active->value, 'updated_at' => now()]);

        $this->info("Promoted {$count} pre-release product(s).");

        return self::SUCCESS;
    }
}
