<?php

namespace Tests\Feature;

use App\Models\Chamber;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\LegalCase;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class AdminSystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_approves_payment_and_extends_package(): void
    {
        $yearly = Plan::create(['name' => 'বার্ষিক', 'type' => 'yearly', 'price' => 5000, 'duration_days' => 365, 'sms_credits' => 3000]);
        $owner = $this->makeChamber(['status' => 'trial', 'subscription_ends_at' => now()->subDay()->toDateString(), 'sms_balance' => 5]);

        $this->actingAs($owner)->post(route('subscription.pay'), ['plan_id' => $yearly->id, 'method' => 'bkash', 'trx_id' => 'TRX123', 'amount' => 5000])
            ->assertSessionHasNoErrors();
        $payment = SubscriptionPayment::firstOrFail();
        $this->assertSame('pending', $payment->status);

        $admin = $this->superAdmin();
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertOk()->assertSee('TRX123');
        $this->actingAs($admin)->post(route('admin.payments.approve', $payment))->assertRedirect();

        $chamber = Chamber::find($owner->chamber_id);
        $this->assertSame('approved', $payment->fresh()->status);
        $this->assertSame('active', $chamber->status);
        $this->assertSame($yearly->id, $chamber->plan_id);
        $this->assertSame(today()->addDays(365)->toDateString(), $chamber->subscription_ends_at->toDateString());
        $this->assertSame(3005, (int) $chamber->sms_balance);
        $this->assertTrue($chamber->isUsable());
        $this->assertSame(1, $owner->notifications()->count());
    }

    public function test_super_admin_can_suspend_and_add_sms(): void
    {
        $owner = $this->makeChamber();
        $admin = $this->superAdmin();
        $this->actingAs($admin)->post(route('admin.chambers.status', $owner->chamber_id), ['status' => 'suspended'])->assertRedirect();
        $this->assertFalse(Chamber::find($owner->chamber_id)->isUsable());
        $this->actingAs($owner)->get(route('dashboard'))->assertRedirect(route('subscription.show'));

        $this->actingAs($admin)->post(route('admin.chambers.sms', $owner->chamber_id), ['credits' => 100]);
        $this->assertSame(150, (int) Chamber::find($owner->chamber_id)->sms_balance);
    }

    public function test_super_admin_creates_chamber_with_owner(): void
    {
        $plan = Plan::create(['name' => 'মাসিক', 'type' => 'monthly', 'price' => 500, 'duration_days' => 30, 'sms_credits' => 200]);
        $this->actingAs($this->superAdmin())->post(route('admin.chambers.store'), [
            'name' => 'হক ল চেম্বার', 'owner_name' => 'Adv. Haque', 'phone' => '01712000000', 'email' => 'haque@test.bd', 'password' => 'password123', 'plan_id' => $plan->id,
        ])->assertSessionHasNoErrors();
        $chamber = Chamber::where('name', 'হক ল চেম্বার')->firstOrFail();
        $this->assertSame($plan->id, $chamber->plan_id);
        $this->assertSame('owner', $chamber->owner->role);
    }

    public function test_cron_url_needs_token(): void
    {
        Settings::set('cron_token', 'cron-secret-123');
        Artisan::shouldReceive('call')->once()->with('schedule:run');
        $this->get('/cron/wrong')->assertForbidden();
        $this->get('/cron/cron-secret-123')->assertOk()->assertSee('OK');
    }

    public function test_send_due_command_runs(): void
    {
        $this->artisan('messages:send-due')->assertSuccessful();
        $this->artisan('app:daily-tasks')->assertSuccessful();
    }

    public function test_installer_is_shown_until_installed(): void
    {
        $this->app->instance('installer.fresh', true);
        $this->get('/login')->assertRedirect('/install');
        $this->get('/install')->assertOk();
        $this->get('/install/database')->assertOk();
        $this->post('/install/database', ['app_name' => 'x'])->assertSessionHasErrors('app_url');
    }

    public function test_installer_is_locked_after_install(): void
    {
        $this->get('/install')->assertNotFound();
    }

    public function test_import_clients_and_cases_from_excel(): void
    {
        $owner = $this->makeChamber();
        $path = tempnam(sys_get_temp_dir(), 'imp').'.xlsx';
        $w = new Writer;
        $w->openToFile($path);
        $w->addRow(Row::fromValues(['case_no', 'case_type', 'section_law', 'court', 'client_name', 'client_mobile', 'client_side', 'first_party', 'second_party', 'opposite_lawyer', 'filing_date', 'status', 'agreed_fee', 'next_hearing_date', 'purpose']));
        $w->addRow(Row::fromValues(['জিআর ৭৭/২০২৬', 'ফৌজদারী', '৩২৩ ধারা', 'চীফ মেট্রোপলিটন ম্যাজিস্ট্রেট আদালত, ঢাকা', 'সালাম মিয়া', '01811223344', '', '', '', '', '', 'running', '15000', today()->addDays(7)->toDateString(), 'হাজিরা']));
        $w->addRow(Row::fromValues(['', '', '', '', 'bad row', '123', '', '', '', '', '', '', '', '', '']));
        $w->close();

        $this->actingAs($owner)->post(route('import.run', 'cases'), [
            'file' => new UploadedFile($path, 'cases.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $case = LegalCase::withoutGlobalScopes()->where('chamber_id', $owner->chamber_id)->where('case_no', 'জিআর ৭৭/২০২৬')->firstOrFail();
        $this->assertSame('সালাম মিয়া', Client::withoutGlobalScopes()->find($case->client_id)->name);
        $this->assertSame(1, Hearing::withoutGlobalScopes()->where('legal_case_id', $case->id)->count());
        $this->assertSame(1, LegalCase::withoutGlobalScopes()->count());
    }

    public function test_reports_export_excel_and_pdf(): void
    {
        $owner = $this->makeChamber();
        $this->actingAs($owner)->get(route('reports.cause-list', ['format' => 'xlsx']))->assertOk()->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $res = $this->actingAs($owner)->get(route('reports.cause-list', ['format' => 'pdf']));
        $res->assertOk();
        $this->assertStringStartsWith('%PDF', $res->baseResponse instanceof \Symfony\Component\HttpFoundation\BinaryFileResponse ? file_get_contents($res->baseResponse->getFile()->getPathname()) : $res->getContent());
    }

    public function test_appearance_settings_save_and_reset(): void
    {
        $admin = $this->superAdmin();
        $this->actingAs($admin)->get(route('admin.appearance.edit'))->assertOk();
        $this->get(route('theme.css'))->assertOk()->assertHeader('content-type', 'text/css; charset=utf-8');
        $this->actingAs($admin)->post(route('admin.appearance.reset'))->assertRedirect();
    }
}
