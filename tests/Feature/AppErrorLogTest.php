<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppErrorLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_and_authenticated_users_can_log_app_errors(): void
    {
        $this->postJson('/api/app-errors', [
            'app_name' => 'gp_app',
            'platform' => 'android',
            'app_version' => '0.2.6+8',
            'error_type' => 'fatal',
            'error_message' => "type 'Null' is not a subtype of type 'num' in type cast",
            'stack_trace' => '#0 User.fromJson',
        ])->assertCreated()
            ->assertJsonStructure(['message', 'id']);

        $this->assertDatabaseHas('app_error_logs', [
            'app_name' => 'gp_app',
            'error_type' => 'fatal',
            'user_id' => null,
        ]);

        $user = User::create([
            'name' => 'Dr Tester',
            'email' => 'crash-tester@example.test',
            'mobile' => '9800112233',
            'role' => 'gp',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/app-errors', [
            'app_name' => 'gp_app',
            'platform' => 'ios',
            'screen' => '/account-settings',
            'error_type' => 'non_fatal',
            'error_message' => 'Test non-fatal error',
        ])->assertCreated();

        $this->assertDatabaseHas('app_error_logs', [
            'user_id' => $user->id,
            'role' => 'gp',
            'platform' => 'ios',
            'screen' => '/account-settings',
        ]);
    }
}
