<?php

use App\Console\Commands\SyncYugiohOfficialSets;
use App\Models\TeamInvitation;
use Illuminate\Support\Facades\Schedule;

Schedule::command(SyncYugiohOfficialSets::class)->monthly()->withoutOverlapping();

Schedule::command('carts:prune')->daily();
Schedule::command('orders:expire-unpaid')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('products:promote-pre-release')->daily()->withoutOverlapping();

Schedule::call(function () {
    TeamInvitation::query()
        ->whereNotNull('expires_at')
        ->where('expires_at', '<', now())
        ->delete();
})->daily()->description('Delete expired team invitations');
