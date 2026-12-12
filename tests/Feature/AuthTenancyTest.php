<?php

namespace Tests\Feature;

use App\Models\Chamber;
use App\Models\Client;
use App\Models\LegalCase;
use App\Models\Plan;
use App\Models\User;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AuthTenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect(route('login'));
    }

    public function test_user_can_log_in_and_see_dashboard(): void
    {
        $owner = $this->makeChamber();
        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
        $this->get(route('dashboard'))->assertOk();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $owner = $this->makeChamber();
        $this->post('/login', ['email' => $owner->email, 'password' => 'nope'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_registration_creates_chamber_on_trial(): void
    {
        Plan::create(['name' => 'ট্রায়াল', 'type' => 'trial', 'price' => 0, 'duration_days' => 14, 'max_cases' => 50, 'sms_credits' => 20, 'is_default_trial' => true]);
        $res = $this->post('/register', [
            'chamber_name' => 'নতুন চেম্বার', 'name' => 'Adv. Karim', 'phone' => '01811111111',
            'email' => 'karim@test.bd', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ]);
        $res->assertRedirect();
        $user = User::where('email', 'karim@test.bd')->firstOrFail();
        $this->assertSame('owner', $user->role);
        $chamber = $user->chamber;
        $this->assertNotNull($chamber);
        $this->assertTrue($chamber->isUsable());
        $this->assertSame(20, (int) $chamber->sms_balance);
    }

    public function test_two_factor_challenge_is_required_when_enabled(): void
    {
        $owner = $this->makeChamber();
        $g = new Google2FA;
        $secret = $g->generateSecretKey();
        $owner->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['RECOVERY-1']])->save();

        $this->post('/login', ['email' => $owner->email, 'password' => 'password'])->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
        $this->post('/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/two-factor', ['code' => $g->getCurrentOtp($secret)])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($owner);
    }

    public function test_recovery_code_works_once(): void
    {
        $owner = $this->makeChamber();
        $owner->forceFill(['two_factor_secret' => (new Google2FA)->generateSecretKey(), 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['RECOVERY-1']])->save();
        $this->post('/login', ['email' => $owner->email, 'password' => 'password']);
        $this->post('/two-factor', ['code' => 'RECOVERY-1'])->assertRedirect(route('dashboard'));
        $this->assertSame([], $owner->fresh()->two_factor_recovery_codes);
    }

    public function test_chambers_cannot_see_each_others_data(): void
    {
        $a = $this->makeChamber(['name' => 'A']);
        $b = $this->makeChamber(['name' => 'B']);
        $clientB = $this->makeClient($b, ['name' => 'গোপন ক্লায়েন্ট']);

        $this->actingAs($a)->get(route('clients.show', $clientB))->assertNotFound();
        $this->actingAs($a)->get(route('clients.index'))->assertOk()->assertDontSee('গোপন ক্লায়েন্ট');
        $this->actingAs($a)->put(route('clients.update', $clientB), ['name' => 'hack', 'mobile' => '01712345678'])->assertNotFound();
        $this->assertSame('গোপন ক্লায়েন্ট', Client::withoutGlobalScopes()->find($clientB->id)->name);

        Tenant::set($a->chamber);
        $this->assertSame(0, Client::count());
        Tenant::set($b->chamber);
        $this->assertSame(1, Client::count());
    }

    public function test_new_records_get_current_chamber(): void
    {
        $a = $this->makeChamber();
        $this->actingAs($a)->post(route('clients.store'), ['name' => 'করিম', 'mobile' => '01912345678'])->assertRedirect();
        $this->assertSame($a->chamber_id, Client::withoutGlobalScopes()->where('name', 'করিম')->value('chamber_id'));
    }

    public function test_cross_chamber_ids_are_rejected_in_forms(): void
    {
        $a = $this->makeChamber();
        $b = $this->makeChamber();
        $clientB = $this->makeClient($b);
        $this->actingAs($a)->post(route('cases.store'), ['client_id' => $clientB->id, 'case_no' => 'X-1', 'status' => 'running'])
            ->assertSessionHasErrors('client_id');
        $this->assertSame(0, LegalCase::withoutGlobalScopes()->count());
    }

    public function test_role_permissions_are_enforced(): void
    {
        $owner = $this->makeChamber();
        $clerk = $this->addUser($owner, 'clerk');
        $accountant = $this->addUser($owner, 'accountant');

        $this->actingAs($clerk)->get(route('clients.index'))->assertOk();
        $this->actingAs($clerk)->get(route('accounts.index'))->assertForbidden();
        $this->actingAs($clerk)->get(route('team.index'))->assertForbidden();
        $this->actingAs($accountant)->get(route('accounts.index'))->assertOk();
        $this->actingAs($accountant)->get(route('cases.create'))->assertForbidden();
        $this->actingAs($accountant)->post(route('clients.store'), ['name' => 'x', 'mobile' => '01712345678'])->assertForbidden();
    }

    public function test_disabled_user_is_logged_out(): void
    {
        $owner = $this->makeChamber();
        $junior = $this->addUser($owner, 'junior');
        $junior->update(['is_active' => false]);
        $this->actingAs($junior)->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_suspended_chamber_is_sent_to_subscription_page(): void
    {
        $owner = $this->makeChamber(['status' => 'suspended']);
        $this->actingAs($owner)->get(route('cases.index'))->assertRedirect(route('subscription.show'));
        $this->actingAs($owner)->get(route('subscription.show'))->assertOk();
    }

    public function test_chamber_users_cannot_open_admin_panel(): void
    {
        $owner = $this->makeChamber();
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_login_is_rate_limited(): void
    {
        $owner = $this->makeChamber();
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => $owner->email, 'password' => 'bad']);
        }
        $this->post('/login', ['email' => $owner->email, 'password' => 'bad'])->assertStatus(429);
    }

    public function test_chamber_model_usable_rules(): void
    {
        $owner = $this->makeChamber(['subscription_ends_at' => now()->subDays(2)->toDateString()]);
        $this->assertFalse(Chamber::find($owner->chamber_id)->isUsable());
    }
}
