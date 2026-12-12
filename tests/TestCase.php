<?php

namespace Tests;

use App\Models\Chamber;
use App\Models\Client;
use App\Models\Plan;
use App\Models\User;
use App\Support\Settings;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
        Tenant::set(null);
    }

    protected function tearDown(): void
    {
        Tenant::set(null);
        parent::tearDown();
    }

    /** A chamber with an owner (and optional plan) for tests that don't need the full seed. */
    protected function makeChamber(array $attrs = [], ?Plan $plan = null, string $role = 'owner'): User
    {
        $chamber = Chamber::create(array_merge(['name' => 'Test Chamber', 'status' => 'active', 'subscription_ends_at' => now()->addMonth()->toDateString(), 'sms_balance' => 50], $attrs));
        if ($plan) {
            $chamber->update(['plan_id' => $plan->id]);
        }

        return User::create(['chamber_id' => $chamber->id, 'name' => 'Owner '.$chamber->id, 'email' => 'owner'.$chamber->id.'-'.uniqid().'@test.bd', 'role' => $role, 'password' => 'password', 'is_active' => true]);
    }

    protected function addUser(User $owner, string $role): User
    {
        return User::create(['chamber_id' => $owner->chamber_id, 'name' => ucfirst($role), 'email' => $role.'-'.uniqid().'@test.bd', 'role' => $role, 'password' => 'password', 'is_active' => true]);
    }

    protected function makeClient(User $owner, array $attrs = []): Client
    {
        return Tenant::run($owner->chamber, fn () => Client::create(array_merge(['name' => 'রহিম উদ্দিন', 'mobile' => '01712345678'], $attrs)));
    }

    protected function superAdmin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin-'.uniqid().'@test.bd', 'role' => 'super_admin', 'password' => 'password', 'is_active' => true]);
    }
}
