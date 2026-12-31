<?php

namespace Tests\Feature\Admin;

use App\Models\Card;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BulkCardDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_bulk_delete_unreferenced_cards_and_their_printings(): void
    {
        $admin = $this->admin();
        $first = Card::factory()->hasPrintings(1)->create();
        $second = Card::factory()->create();

        $this->actingAs($admin)->post('/admin/cards/bulk-delete', [
            'ids' => [$first->ulid, $second->ulid],
        ])->assertRedirect('/admin/cards')->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('cards', ['id' => $first->id]);
        $this->assertDatabaseMissing('cards', ['id' => $second->id]);
        $this->assertDatabaseMissing('card_printings', ['card_id' => $first->id]);
    }

    public function test_bulk_delete_rejects_referenced_cards_without_deleting_any_selection(): void
    {
        $admin = $this->admin();
        $referencedProduct = Product::factory()->single()->create();
        $referencedCardId = $referencedProduct->singleDetail->cardPrinting->card_id;
        $safeCard = Card::factory()->create();
        $referencedCard = Card::query()->findOrFail($referencedCardId);

        $this->actingAs($admin)->post('/admin/cards/bulk-delete', [
            'ids' => [$safeCard->ulid, $referencedCard->ulid],
        ])->assertSessionHasErrors('ids');

        $this->assertDatabaseHas('cards', ['id' => $safeCard->id]);
        $this->assertDatabaseHas('cards', ['id' => $referencedCard->id]);
    }

    public function test_bulk_delete_requires_admin_authorization(): void
    {
        $card = Card::factory()->create();
        $customer = User::factory()->create();
        $customer->assignRole(Role::CUSTOMER);

        $this->post('/admin/cards/bulk-delete', ['ids' => [$card->ulid]])->assertRedirect('/login');
        $this->actingAs($customer)->post('/admin/cards/bulk-delete', ['ids' => [$card->ulid]])->assertForbidden();
        $this->assertDatabaseHas('cards', ['id' => $card->id]);
    }

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::ADMIN);

        return $user;
    }
}
