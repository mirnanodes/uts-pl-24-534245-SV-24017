<?php

namespace Tests\Feature;

use App\Models\Gear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * One group of tests per acceptance criterion in docs/reservasi/PRD.md.
 */
class ReservationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2027-01-01 00:00:00');
        Sanctum::actingAs(User::factory()->create());
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function reserve(Gear $gear, array $overrides = []): TestResponse
    {
        return $this->postJson('/api/reservations', array_merge([
            'gear_id' => $gear->id,
            'renter_name' => 'Budi',
            'quantity' => 1,
            'pickup_at' => '2027-01-10T08:00:00Z',
            'return_at' => '2027-01-12T17:00:00Z',
        ], $overrides));
    }

    // Criterion 1: enough stock.

    public function test_reservation_is_saved_and_listed(): void
    {
        $gear = Gear::factory()->create(['name' => 'Tenda Dome 4P', 'stock' => 3]);

        $this->reserve($gear)
            ->assertCreated()
            ->assertJsonPath('data.renter_name', 'Budi');

        $this->getJson('/api/reservations')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.gear_name', 'Tenda Dome 4P');
    }

    public function test_pickup_time_with_offset_is_stored_in_utc(): void
    {
        $gear = Gear::factory()->create(['stock' => 1]);

        $this->reserve($gear, ['pickup_at' => '2027-01-10T08:00:00+07:00'])->assertCreated();

        $this->assertDatabaseHas('reservations', ['pickup_at' => '2027-01-10 01:00:00']);
    }

    public function test_return_must_be_after_pickup(): void
    {
        $gear = Gear::factory()->create(['stock' => 1]);

        $this->reserve($gear, ['return_at' => '2027-01-09T08:00:00Z'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('return_at');
    }

    // Criterion 2: not enough stock.

    public function test_quantity_above_remaining_stock_is_rejected(): void
    {
        $gear = Gear::factory()->create(['stock' => 3]);
        $this->reserve($gear, ['quantity' => 2])->assertCreated();

        $response = $this->reserve($gear, ['quantity' => 2])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quantity');
        $this->assertStringContainsString('sisa 1', $response->json('errors.quantity.0'));

        $this->reserve($gear, ['quantity' => 1])->assertCreated();
    }

    public function test_two_short_reservations_after_each_other_use_the_same_unit(): void
    {
        $gear = Gear::factory()->create(['stock' => 2]);
        $this->reserve($gear, ['pickup_at' => '2027-01-10T08:00:00Z', 'return_at' => '2027-01-11T08:00:00Z'])->assertCreated();
        $this->reserve($gear, ['pickup_at' => '2027-01-12T08:00:00Z', 'return_at' => '2027-01-13T08:00:00Z'])->assertCreated();

        // At most one unit is out at any moment, so one is still free.
        $this->reserve($gear, ['pickup_at' => '2027-01-10T08:00:00Z', 'return_at' => '2027-01-13T08:00:00Z'])->assertCreated();
    }

    // Criterion 3: gear is ready one hour after cleaning, automatically.

    public function test_gear_is_ready_exactly_one_hour_after_cleaning(): void
    {
        $gear = Gear::factory()->create(['stock' => 1]);
        $this->putJson("/api/gears/{$gear->id}/cleaning", [
            'cleaning_level' => 'heavy',
            'cleaning_done_at' => '2027-01-12T10:00:00Z',
        ])->assertOk()->assertJsonPath('data.cleaning_level', 'heavy');

        $this->reserve($gear, ['pickup_at' => '2027-01-12T10:59:00Z', 'return_at' => '2027-01-14T10:00:00Z'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('pickup_at');

        $this->reserve($gear, ['pickup_at' => '2027-01-12T11:00:00Z', 'return_at' => '2027-01-14T10:00:00Z'])
            ->assertCreated();
    }

    // Criterion 4: broken gear.

    public function test_gear_that_needs_repair_is_rejected_until_owner_reactivates_it(): void
    {
        $gear = Gear::factory()->needsRepair()->create(['stock' => 1]);

        $this->reserve($gear)->assertUnprocessable()->assertJsonValidationErrors('gear_id');

        $gear->update(['condition' => 'good']);

        $this->reserve($gear)->assertCreated();
    }

    // Criterion 5: cancelling, with a 12 hour limit.

    public function test_cancel_13_hours_before_pickup_frees_the_stock(): void
    {
        $gear = Gear::factory()->create(['stock' => 1]);
        $id = $this->reserve($gear)->json('data.id');

        $this->travelTo('2027-01-09 19:00:00');
        $this->patchJson("/api/reservations/{$id}/cancel")->assertOk();

        $this->reserve($gear)->assertCreated();
    }

    public function test_cancel_exactly_12_hours_before_pickup_is_allowed(): void
    {
        $id = $this->reserve(Gear::factory()->create(['stock' => 1]))->json('data.id');

        $this->travelTo('2027-01-09 20:00:00');

        $this->patchJson("/api/reservations/{$id}/cancel")->assertOk();
    }

    public function test_cancel_11_hours_before_pickup_is_rejected(): void
    {
        $id = $this->reserve(Gear::factory()->create(['stock' => 1]))->json('data.id');

        $this->travelTo('2027-01-09 21:00:00');

        $this->patchJson("/api/reservations/{$id}/cancel")->assertConflict();
        $this->assertDatabaseHas('reservations', ['id' => $id, 'cancelled_at' => null]);
    }

    // Criterion 6: gear with reservations cannot be deleted.

    public function test_gear_with_reservations_cannot_be_deleted(): void
    {
        $gear = Gear::factory()->create(['stock' => 1]);
        $this->reserve($gear)->assertCreated();

        $this->deleteJson("/api/gears/{$gear->id}")->assertConflict();
        $this->assertDatabaseHas('gears', ['id' => $gear->id]);
    }
}
