<?php

namespace Tests\Feature;

use App\Models\CardSet;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncYugiohOfficialSetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_sets_idempotently_and_preserves_curated_data(): void
    {
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsets.php' => Http::response([
                ['set_name' => 'Legend of Blue Eyes White Dragon', 'set_code' => 'LOB', 'num_of_cards' => 126, 'tcg_date' => '2002-03-08'],
            ]),
            'https://images.ygoprodeck.com/*' => Http::response('', 404),
        ]);
        $set = CardSet::factory()->create(['name' => 'Staff Name', 'code' => 'LOB', 'total_cards' => 200, 'release_date' => '2002-03-09', 'description' => 'Curated copy']);

        $this->artisan('sets:sync-yugioh-official')->assertFailed();
        $this->artisan('sets:sync-yugioh-official')->assertFailed();

        $this->assertDatabaseCount('card_sets', 1);
        $this->assertDatabaseHas('card_sets', ['id' => $set->id, 'name' => 'Staff Name', 'total_cards' => 200, 'release_date' => '2002-03-09 00:00:00', 'description' => 'Curated copy']);
    }

    public function test_command_creates_metadata_when_image_host_fails(): void
    {
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsets.php' => Http::response([
                ['set_name' => 'Metal Raiders', 'set_code' => 'MRD', 'num_of_cards' => 144, 'tcg_date' => '2002-06-26'],
            ]),
            'https://images.ygoprodeck.com/images/sets/MRD.jpg' => Http::response('', 404),
        ]);

        $this->artisan('sets:sync-yugioh-official')->assertFailed();

        $this->assertDatabaseHas('card_sets', ['code' => 'MRD', 'name' => 'Metal Raiders', 'total_cards' => 144]);
    }

    public function test_command_stores_processed_set_artwork_locally(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(2, 2);
        ob_start();
        imagepng($image);
        $png = ob_get_clean();
        imagedestroy($image);
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsets.php' => Http::response([
                ['set_name' => 'Pharaoh’s Servant', 'set_code' => 'PSV', 'num_of_cards' => 105, 'tcg_date' => '2002-10-20'],
            ]),
            'https://images.ygoprodeck.com/images/sets/PSV.jpg' => Http::response($png, 200, ['Content-Type' => 'image/png']),
        ]);

        $this->artisan('sets:sync-yugioh-official')->assertSuccessful();

        $set = CardSet::query()->where('code', 'PSV')->firstOrFail();
        $this->assertNotNull($set->image_path);
        $this->assertNotNull($set->image_thumb_path);
        Storage::disk('public')->assertExists($set->image_path);
        Storage::disk('public')->assertExists($set->image_thumb_path);
    }

    public function test_admin_sync_endpoint_is_protected_and_returns_synced_count(): void
    {
        Http::fake([
            'https://db.ygoprodeck.com/api/v7/cardsets.php' => Http::response([
                ['set_name' => 'Spell Ruler', 'set_code' => 'MRT', 'num_of_cards' => 104, 'tcg_date' => '2002-09-16'],
            ]),
            'https://images.ygoprodeck.com/*' => Http::response('', 404),
        ]);
        $admin = User::factory()->create();
        $admin->assignRole(Role::ADMIN);

        $this->postJson('/admin/card-sets/sync')->assertUnauthorized();
        $this->actingAs($admin)->postJson('/admin/card-sets/sync')->assertOk()->assertJsonPath('synced', 1);
        $this->assertDatabaseHas('card_sets', ['code' => 'MRT']);
    }
}
