<?php

namespace Tests\Feature;

use App\Enums\GearCategory;
use App\Enums\GearCondition;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class StructuredLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_a_gear_writes_an_info_log_with_context(): void
    {
        Log::spy();
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->postJson('/api/gears', [
            'name' => 'Tenda Dome 4P',
            'category' => GearCategory::Tent->value,
            'daily_price' => 45000,
            'stock' => 5,
            'condition' => GearCondition::Good->value,
        ])->assertCreated();

        Log::shouldHaveReceived('info')->with('Data alat baru disimpan', Mockery::on(
            fn (array $context) => $context['event'] === 'gear.created'
                && $context['user_id'] === $user->id
                && isset($context['gear_id'])
        ));
    }

    public function test_failed_validation_writes_a_warning_with_field_names_only(): void
    {
        Log::spy();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/gears', ['name' => ''])->assertUnprocessable();

        Log::shouldHaveReceived('warning')->with('Validasi data alat gagal', Mockery::on(
            fn (array $context) => $context['event'] === 'gear.validation_failed'
                && in_array('name', $context['failed_fields'], true)
        ));
    }

    public function test_failed_login_never_logs_the_email_or_password(): void
    {
        Log::spy();

        $this->postJson('/api/login', [
            'email' => 'tidak.ada@summitgear.test',
            'password' => 'rahasia-sekali',
        ])->assertUnprocessable();

        Log::shouldHaveReceived('warning')->with('Login gagal', Mockery::on(
            fn (array $context) => ! str_contains(json_encode($context), 'tidak.ada@summitgear.test')
                && ! str_contains(json_encode($context), 'rahasia-sekali')
        ));
    }

    public function test_every_response_carries_a_request_id(): void
    {
        $this->getJson('/api/health')->assertHeader('X-Request-Id');
    }
}
