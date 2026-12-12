<?php

namespace Tests\Feature;

use App\Models\Chamber;
use App\Models\Hearing;
use App\Models\LegalCase;
use App\Models\MessageLog;
use App\Services\HearingService;
use App\Services\Messaging\MessageService;
use App\Services\Messaging\SmsGateway;
use App\Support\Settings;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MessagingTest extends TestCase
{
    use RefreshDatabase;

    protected function gateway(array $extra = []): void
    {
        Settings::set('sms_gateway', array_merge([
            'provider' => 'custom', 'method' => 'GET', 'url' => 'https://sms.example.test/send',
            'params' => "api_key={api_key}\nto={number}\nmessage={message}", 'api_key' => 'KEY123',
            'success_keyword' => '"ok":true', 'webhook_token' => 'hook-secret',
        ], $extra));
    }

    protected function hearingFor($owner, int $days = 5): Hearing
    {
        $client = $this->makeClient($owner);

        return Tenant::run($owner->chamber, function () use ($client, $days) {
            $case = LegalCase::create(['client_id' => $client->id, 'case_no' => 'সিআর ৪৫/২০২৬', 'court_name' => 'মহানগর দায়রা জজ আদালত', 'status' => 'running']);

            return app(HearingService::class)->create($case, ['hearing_date' => today()->addDays($days)->toDateString(), 'purpose' => 'চার্জ শুনানি']);
        });
    }

    public function test_segments_count_bangla_and_english(): void
    {
        $this->assertSame(1, SmsGateway::segments(str_repeat('a', 160)));
        $this->assertSame(2, SmsGateway::segments(str_repeat('a', 161)));
        $this->assertSame(1, SmsGateway::segments(str_repeat('ক', 70)));
        $this->assertSame(2, SmsGateway::segments(str_repeat('ক', 71)));
    }

    public function test_template_placeholders_are_filled(): void
    {
        $owner = $this->makeChamber();
        $hearing = $this->hearingFor($owner);
        $text = MessageService::render('প্রিয় {client_name}, মামলা {case_no} এর তারিখ {date}, {court}। উদ্দেশ্য: {purpose}', MessageService::vars($hearing));
        $this->assertStringContainsString('রহিম উদ্দিন', $text);
        $this->assertStringContainsString('সিআর ৪৫/২০২৬', $text);
        $this->assertStringContainsString('মহানগর দায়রা জজ আদালত', $text);
        $this->assertStringContainsString('চার্জ শুনানি', $text);
        $this->assertStringNotContainsString('{', $text);
    }

    public function test_due_reminder_is_sent_through_gateway_and_balance_is_charged(): void
    {
        $this->gateway();
        Http::fake(['sms.example.test/*' => Http::response(['ok' => true, 'message_id' => 'MID-1'])]);
        $owner = $this->makeChamber(['sms_balance' => 10]);
        $hearing = $this->hearingFor($owner, 2);

        $this->travelTo(today()->addDay()->setTime(10, 0));
        $sent = app(MessageService::class)->sendDue();
        $this->assertGreaterThanOrEqual(1, $sent);

        $log = MessageLog::withoutGlobalScopes()->where('hearing_id', $hearing->id)->where('status', 'sent')->firstOrFail();
        $this->assertSame('MID-1', $log->provider_message_id);
        $this->assertLessThan(10, Chamber::find($owner->chamber_id)->sms_balance);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'api_key=KEY123') && str_contains($r->url(), 'to=8801712345678'));

        // Delivery report webhook marks it delivered.
        $this->get('/webhooks/sms/hook-secret?message_id=MID-1&status=delivered')->assertOk();
        $this->assertSame('delivered', $log->fresh()->status);
        $this->get('/webhooks/sms/wrong?message_id=MID-1&status=failed')->assertForbidden();
    }

    public function test_no_balance_means_no_send(): void
    {
        $this->gateway();
        Http::fake();
        $owner = $this->makeChamber(['sms_balance' => 0]);
        $client = $this->makeClient($owner);
        $log = app(MessageService::class)->queue($owner->chamber, $client, 'sms', 'manual', 'পরীক্ষা');
        $this->assertSame('failed', $log->fresh()->status);
        $this->assertSame('Insufficient SMS balance', $log->fresh()->error);
        Http::assertNothingSent();
    }

    public function test_chamber_own_gateway_is_not_charged(): void
    {
        Http::fake(['own.example.test/*' => Http::response('SMS SUBMITTED')]);
        $owner = $this->makeChamber(['sms_balance' => 0, 'settings' => ['own_sms_gateway' => true, 'sms_gateway' => ['method' => 'GET', 'url' => 'https://own.example.test/api', 'params' => "to={number}\nmsg={message}", 'success_keyword' => 'SMS SUBMITTED']]]);
        $client = $this->makeClient($owner);
        $log = app(MessageService::class)->queue($owner->chamber, $client, 'sms', 'manual', 'hello');
        $this->assertSame('sent', $log->fresh()->status);
        $this->assertSame(0, (int) Chamber::find($owner->chamber_id)->sms_balance);
    }

    public function test_reminder_is_cancelled_if_hearing_is_done(): void
    {
        $this->gateway();
        Http::fake();
        $owner = $this->makeChamber();
        $hearing = $this->hearingFor($owner, 2);
        $hearing->update(['status' => 'done']);
        $this->travelTo(today()->addDay()->setTime(10, 0));
        app(MessageService::class)->sendDue();
        $this->assertSame(0, MessageLog::withoutGlobalScopes()->where('hearing_id', $hearing->id)->where('status', 'sent')->count());
        Http::assertNothingSent();
    }

    public function test_whatsapp_cloud_template_message(): void
    {
        Settings::set('whatsapp', ['phone_number_id' => '1234', 'access_token' => 'TOKEN', 'api_version' => 'v21.0', 'language' => 'bn', 'templates' => ['reminder_day' => 'hearing_reminder'], 'param_order' => 'client_name,case_no,court,date,purpose']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.X']]])]);
        $this->travelTo(today()->setTime(8, 0));
        $owner = $this->makeChamber(['settings' => ['whatsapp_reminders' => true, 'sms_reminders' => false]]);
        $hearing = $this->hearingFor($owner, 1);

        $this->travelTo(today()->setTime(12, 0));
        app(MessageService::class)->sendDue();
        $log = MessageLog::withoutGlobalScopes()->where('hearing_id', $hearing->id)->where('channel', 'whatsapp')->firstOrFail();
        $this->assertSame('sent', $log->status);
        $this->assertSame('wamid.X', $log->provider_message_id);
        Http::assertSent(fn (Request $r) => $r->url() === 'https://graph.facebook.com/v21.0/1234/messages'
            && $r['template']['name'] === 'hearing_reminder'
            && $r['template']['components'][0]['parameters'][1]['text'] === 'সিআর ৪৫/২০২৬'
            && $r->hasHeader('Authorization', 'Bearer TOKEN'));
    }

    public function test_whatsapp_failure_offers_wa_me_link(): void
    {
        $owner = $this->makeChamber();
        $client = $this->makeClient($owner);
        $this->actingAs($owner)->post(route('messages.send'), ['client_id' => $client->id, 'channel' => 'whatsapp', 'message' => 'আগামীকাল শুনানি'])
            ->assertSessionHas('wa_link', fn ($link) => str_starts_with($link, 'https://wa.me/8801712345678'));
    }

    public function test_manual_sms_from_screen(): void
    {
        $this->gateway();
        Http::fake(['sms.example.test/*' => Http::response(['ok' => true])]);
        $owner = $this->makeChamber();
        $this->actingAs($owner)->post(route('messages.send'), ['to' => '01812345678', 'channel' => 'sms', 'message' => 'Test'])->assertSessionHas('success');
        $this->assertSame(1, MessageLog::withoutGlobalScopes()->where('status', 'sent')->count());
    }

    public function test_invalid_mobile_is_rejected(): void
    {
        $owner = $this->makeChamber();
        $this->actingAs($owner)->post(route('messages.send'), ['to' => '12345', 'channel' => 'sms', 'message' => 'x'])->assertSessionHasErrors('to');
    }
}
