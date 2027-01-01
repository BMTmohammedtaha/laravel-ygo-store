<?php

namespace App\Console\Commands;

use App\Services\Cards\YgoProDeckSetSyncService;
use Illuminate\Console\Command;

class SyncYugiohOfficialSets extends Command
{
    protected $signature = 'sets:sync-yugioh-official';

    protected $description = 'Sync Yu-Gi-Oh set catalog metadata and artwork from YGOPRODeck';

    public function handle(YgoProDeckSetSyncService $sync): int
    {
        $result = $sync->sync();
        $this->info("Synced {$result['synced']} sets.");
        foreach ($result['errors'] as $error) {
            $this->error($error);
        }

        return $result['errors'] === [] ? self::SUCCESS : self::FAILURE;
    }
}
