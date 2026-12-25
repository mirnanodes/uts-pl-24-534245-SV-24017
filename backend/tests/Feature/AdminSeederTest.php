<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_not_created_without_a_password(): void
    {
        config(['summitgear.admin.password' => null]);

        $this->seed(AdminUserSeeder::class);

        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_is_created_with_the_password_from_env(): void
    {
        config(['summitgear.admin.password' => 'kata-sandi-dari-env']);

        $this->seed(AdminUserSeeder::class);

        $admin = User::firstWhere('email', config('summitgear.admin.email'));
        $this->assertNotNull($admin);
        $this->assertTrue(password_verify('kata-sandi-dari-env', $admin->password));
    }
}
