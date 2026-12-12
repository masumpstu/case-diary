<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\LegalCase;
use App\Models\Plan;
use App\Support\Settings;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PortalDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    protected function upload($owner, array $extra = []): Document
    {
        $res = $this->actingAs($owner)->post(route('documents.store'), array_merge([
            'files' => [UploadedFile::fake()->create('order-sheet.pdf', 120, 'application/pdf')],
            'title' => 'আদেশনামা', 'folder' => 'আদেশ', 'tags' => 'order,2026',
        ], $extra));
        $res->assertSessionHasNoErrors()->assertRedirect();

        return Tenant::run($owner->chamber, fn () => Document::latest('id')->firstOrFail());
    }

    public function test_upload_is_private_and_needs_signed_url(): void
    {
        $owner = $this->makeChamber();
        $doc = $this->upload($owner);
        $version = $doc->latestVersion;
        Storage::disk('local')->assertExists($version->path);
        $this->assertGreaterThan(0, $owner->chamber->fresh()->storage_used);

        $this->actingAs($owner)->get(route('files.document', $version))->assertForbidden(); // unsigned
        $this->actingAs($owner)->get($doc->signedUrl())->assertOk();

        $other = $this->makeChamber();
        $this->actingAs($other)->get($doc->signedUrl())->assertForbidden();
        $this->actingAs($other)->get(route('documents.show', $doc))->assertNotFound();
    }

    public function test_dangerous_files_are_rejected(): void
    {
        $owner = $this->makeChamber();
        $this->actingAs($owner)->post(route('documents.store'), [
            'files' => [UploadedFile::fake()->create('shell.php', 1, 'application/x-php')], 'title' => 'x',
        ])->assertSessionHasErrors('files.0');
        $this->assertSame(0, Document::withoutGlobalScopes()->count());
    }

    public function test_storage_quota_is_enforced(): void
    {
        $plan = Plan::create(['name' => 'ছোট', 'type' => 'monthly', 'duration_days' => 30, 'max_storage_mb' => 1]);
        $owner = $this->makeChamber([], $plan);
        $this->actingAs($owner)->post(route('documents.store'), [
            'files' => [UploadedFile::fake()->create('big.pdf', 2048, 'application/pdf')], 'title' => 'বড় ফাইল',
        ])->assertSessionHas('error');
        $this->assertSame(0, Document::withoutGlobalScopes()->count());
    }

    public function test_scanner_json_upload(): void
    {
        $owner = $this->makeChamber();
        $this->actingAs($owner)->postJson(route('documents.store'), [
            'files' => [UploadedFile::fake()->create('scan.pdf', 50, 'application/pdf')],
            'title' => 'স্ক্যান', 'ocr_text' => 'মামলা নং ১২',
        ])->assertOk()->assertJson(['ok' => true]);
        $doc = Document::withoutGlobalScopes()->firstOrFail();
        $this->assertStringContainsString('মামলা নং ১২', (string) $doc->ocr_text);
    }

    public function test_client_portal_otp_login_and_shared_documents(): void
    {
        Settings::set('portal_demo_otp', true);
        $owner = $this->makeChamber();
        $client = $this->makeClient($owner, ['portal_enabled' => true, 'mobile' => '01755555555']);
        $otherClient = $this->makeClient($owner, ['portal_enabled' => true, 'mobile' => '01766666666', 'name' => 'অন্য ক্লায়েন্ট']);
        $case = Tenant::run($owner->chamber, fn () => LegalCase::create(['client_id' => $client->id, 'case_no' => 'পোর্টাল ১/২০২৬', 'status' => 'running']));
        $shared = $this->upload($owner, ['legal_case_id' => $case->id, 'shared_with_client' => 1, 'title' => 'শেয়ার করা আদেশ']);
        $private = $this->upload($owner, ['legal_case_id' => $case->id, 'title' => 'অভ্যন্তরীণ নোট']);
        auth()->guard('web')->logout();

        $this->post(route('portal.otp'), ['mobile' => '+8801755555555'])->assertRedirect(route('portal.verify'));
        $code = session('portal.demo_code');
        $this->assertNotNull($code, 'Demo OTP should be shown when SMS cannot be sent');
        $this->post(route('portal.verify.submit'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post(route('portal.verify.submit'), ['code' => $code])->assertRedirect(route('portal.dashboard'));
        $this->assertAuthenticatedAs($client, 'client');

        $this->get(route('portal.dashboard'))->assertOk()->assertSee('পোর্টাল ১/২০২৬')->assertSee('শেয়ার করা আদেশ')->assertDontSee('অভ্যন্তরীণ নোট');
        $this->get(route('portal.case', $case))->assertOk();
        $this->get(route('portal.document', $shared))->assertRedirect();
        $this->get(route('portal.document', $private))->assertNotFound();
        $this->get($shared->signedUrl())->assertOk();
        $this->get($private->signedUrl())->assertForbidden();

        $otherCase = Tenant::run($owner->chamber, fn () => LegalCase::create(['client_id' => $otherClient->id, 'case_no' => 'অন্য ২', 'status' => 'running']));
        $this->get(route('portal.case', $otherCase))->assertNotFound();

        // Client logins never reach the lawyer app.
        $this->app['auth']->shouldUse('web');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_unknown_number_gets_same_response_and_no_code(): void
    {
        Settings::set('portal_demo_otp', true);
        $this->post(route('portal.otp'), ['mobile' => '01799999999'])->assertRedirect(route('portal.verify'));
        $this->assertNull(session('portal.demo_code'));
        $this->post(route('portal.verify.submit'), ['code' => '123456'])->assertSessionHasErrors('code');
    }

    public function test_demo_code_is_hidden_when_demo_mode_is_off(): void
    {
        $owner = $this->makeChamber();
        $this->makeClient($owner, ['portal_enabled' => true, 'mobile' => '01755555555']);
        $this->post(route('portal.otp'), ['mobile' => '01755555555']);
        $this->assertNull(session('portal.demo_code'));
    }

    public function test_portal_disabled_client_cannot_log_in(): void
    {
        Settings::set('portal_demo_otp', true);
        $owner = $this->makeChamber();
        $this->makeClient($owner, ['portal_enabled' => false, 'mobile' => '01755555555']);
        $this->post(route('portal.otp'), ['mobile' => '01755555555']);
        $this->assertNull(session('portal.demo_code'));
    }
}
