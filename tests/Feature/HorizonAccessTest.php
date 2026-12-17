<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class HorizonAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_listed_accounts_may_open_horizon(): void
    {
        config(['horizon.allowed_emails' => ['admin@example.com']]);
        $admin = User::factory()->create(['email' => 'admin@example.com']);
        $user = User::factory()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('viewHorizon'));
        $admin->email_verified_at = null;
        $this->assertFalse(Gate::forUser($admin)->allows('viewHorizon'));
        $this->assertFalse(Gate::forUser($user)->allows('viewHorizon'));
        $this->assertFalse(Gate::allows('viewHorizon'));
    }
}
