<?php

namespace Tests\Feature;

use App\Models\Court;
use App\Models\Hearing;
use App\Models\LegalCase;
use App\Models\MessageLog;
use App\Models\Plan;
use App\Support\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CaseHearingTest extends TestCase
{
    use RefreshDatabase;

    protected function caseFor($owner, array $extra = [])
    {
        $client = $this->makeClient($owner);
        $court = Court::create(['name_bn' => 'যুগ্ম জেলা জজ আদালত, ঢাকা', 'name_en' => 'Joint District Judge Court, Dhaka', 'district' => 'ঢাকা', 'category' => 'civil', 'search_text' => 'যুগ্ম জেলা জজ আদালত ঢাকা joint district judge court dhaka']);
        $this->actingAs($owner)->post(route('cases.store'), array_merge([
            'client_id' => $client->id, 'case_no' => 'দেওয়ানী ১২/২০২৬', 'case_type' => 'দেওয়ানী', 'court_id' => $court->id,
            'client_side' => array_key_first(LegalCase::SIDES), 'status' => 'running', 'agreed_fee' => 20000,
            'first_hearing_date' => today()->addDays(10)->toDateString(), 'first_hearing_purpose' => 'শুনানি',
        ], $extra))->assertRedirect()->assertSessionHasNoErrors();

        return Tenant::run($owner->chamber, fn () => LegalCase::latest('id')->firstOrFail());
    }

    public function test_case_with_first_hearing_schedules_reminders(): void
    {
        $owner = $this->makeChamber();
        $case = $this->caseFor($owner);
        $this->assertSame($owner->chamber_id, $case->chamber_id);

        $hearing = Hearing::withoutGlobalScopes()->where('legal_case_id', $case->id)->firstOrFail();
        $this->assertSame(today()->addDays(10)->toDateString(), $hearing->hearing_date->toDateString());
        $types = MessageLog::withoutGlobalScopes()->where('hearing_id', $hearing->id)->where('status', 'scheduled')->pluck('type')->sort()->values()->all();
        $this->assertSame(['reminder_before', 'reminder_day'], $types);

        $log = MessageLog::withoutGlobalScopes()->where('hearing_id', $hearing->id)->first();
        $this->assertStringContainsString('দেওয়ানী ১২/২০২৬', $log->message);
        $this->assertStringContainsString('রহিম উদ্দিন', $log->message);
    }

    public function test_sms_disabled_client_gets_no_reminders(): void
    {
        $owner = $this->makeChamber();
        $client = $this->makeClient($owner, ['sms_enabled' => false]);
        $this->actingAs($owner)->post(route('cases.store'), [
            'client_id' => $client->id, 'case_no' => 'C-2', 'status' => 'running',
            'first_hearing_date' => today()->addDays(5)->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame(0, MessageLog::withoutGlobalScopes()->count());
    }

    public function test_hearing_result_creates_next_hearing_and_moves_reminders(): void
    {
        $owner = $this->makeChamber();
        $case = $this->caseFor($owner);
        $hearing = Hearing::withoutGlobalScopes()->where('legal_case_id', $case->id)->firstOrFail();

        $next = today()->addDays(30)->toDateString();
        $this->actingAs($owner)->post(route('hearings.result.save', $hearing), [
            'result' => 'সাক্ষী অনুপস্থিত, সময় মঞ্জুর।', 'next_date' => $next, 'next_purpose' => 'সাক্ষ্য', 'notify_client' => 0,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $hearing->refresh();
        $this->assertSame('done', $hearing->status);
        $this->assertNotNull($hearing->next_hearing_id);
        $nextHearing = Hearing::withoutGlobalScopes()->find($hearing->next_hearing_id);
        $this->assertSame($next, $nextHearing->hearing_date->toDateString());
        $this->assertSame('সাক্ষ্য', $nextHearing->purpose);
        $this->assertSame($next, $case->fresh()->next_hearing_date?->toDateString());

        $this->assertSame(0, MessageLog::withoutGlobalScopes()->where('hearing_id', $hearing->id)->where('status', 'scheduled')->count());
        $this->assertSame(2, MessageLog::withoutGlobalScopes()->where('hearing_id', $nextHearing->id)->where('status', 'scheduled')->count());
    }

    public function test_result_can_close_case_and_notify_client(): void
    {
        $owner = $this->makeChamber();
        $case = $this->caseFor($owner);
        $hearing = Hearing::withoutGlobalScopes()->where('legal_case_id', $case->id)->firstOrFail();

        $this->actingAs($owner)->post(route('hearings.result.save', $hearing), [
            'result' => 'রায় আমাদের পক্ষে।', 'case_status' => 'won', 'notify_client' => 1,
        ])->assertSessionHasNoErrors();

        $this->assertSame('won', $case->fresh()->status);
        $result = MessageLog::withoutGlobalScopes()->where('hearing_id', $hearing->id)->where('type', 'result')->first();
        $this->assertNotNull($result);
        // No gateway configured in tests, so the send fails but is logged.
        $this->assertSame('failed', $result->status);
    }

    public function test_next_date_must_not_be_before_the_hearing(): void
    {
        $owner = $this->makeChamber();
        $case = $this->caseFor($owner);
        $hearing = Hearing::withoutGlobalScopes()->where('legal_case_id', $case->id)->firstOrFail();
        $this->actingAs($owner)->post(route('hearings.result.save', $hearing), [
            'result' => 'x', 'next_date' => today()->toDateString(),
        ])->assertSessionHasErrors('next_date');
    }

    public function test_package_case_limit_is_enforced(): void
    {
        $plan = Plan::create(['name' => 'ছোট', 'type' => 'monthly', 'price' => 100, 'duration_days' => 30, 'max_cases' => 1]);
        $owner = $this->makeChamber([], $plan);
        $this->caseFor($owner);
        $client = $this->makeClient($owner, ['mobile' => '01700000000']);
        $this->actingAs($owner)->post(route('cases.store'), ['client_id' => $client->id, 'case_no' => 'C-9', 'status' => 'running']);
        $this->assertSame(1, LegalCase::withoutGlobalScopes()->where('chamber_id', $owner->chamber_id)->count());
    }

    public function test_case_list_search_and_print(): void
    {
        $owner = $this->makeChamber();
        $this->caseFor($owner);
        $this->actingAs($owner)->get(route('cases.index', ['q' => '১২/২০২৬']))->assertOk()->assertSee('দেওয়ানী ১২/২০২৬');
        $this->actingAs($owner)->get(route('cases.index', ['q' => 'nothing-like-this']))->assertOk()->assertDontSee('দেওয়ানী ১২/২০২৬');
    }

    public function test_payments_reduce_due(): void
    {
        $owner = $this->makeChamber();
        $case = $this->caseFor($owner);
        $this->actingAs($owner)->post(route('payments.store'), [
            'legal_case_id' => $case->id, 'amount' => 5000, 'method' => 'cash', 'paid_at' => today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $case = $case->fresh();
        $this->assertEquals(5000, $case->paidAmount());
        $this->assertEquals(15000, $case->dueAmount());
    }

    public function test_court_search_finds_bangla_and_english(): void
    {
        $owner = $this->makeChamber();
        $court = Court::create(['name_bn' => 'চীফ জুডিশিয়াল ম্যাজিস্ট্রেট আদালত, খুলনা', 'name_en' => 'Chief Judicial Magistrate Court, Khulna', 'district' => 'খুলনা', 'district_en' => 'Khulna', 'category' => 'magistracy', 'search_text' => 'চীফ জুডিশিয়াল ম্যাজিস্ট্রেট আদালত খুলনা chief judicial magistrate court khulna']);
        $this->actingAs($owner)->getJson(route('courts.search', ['q' => 'খুলনা']))->assertOk()->assertJsonFragment(['id' => $court->id]);
        $this->actingAs($owner)->getJson(route('courts.search', ['q' => 'chief khulna']))->assertOk()->assertJsonFragment(['id' => $court->id]);
    }

    public function test_custom_court_is_private_to_chamber(): void
    {
        $a = $this->makeChamber();
        $b = $this->makeChamber();
        $this->actingAs($a)->postJson(route('courts.store'), ['name_bn' => 'বিশেষ ট্রাইব্যুনাল-৯', 'district' => 'ঢাকা'])->assertSuccessful();
        $this->actingAs($b)->getJson(route('courts.search', ['q' => 'ট্রাইব্যুনাল-৯']))->assertOk()->assertJsonCount(0);
        $this->actingAs($a)->getJson(route('courts.search', ['q' => 'ট্রাইব্যুনাল-৯']))->assertOk()->assertJsonCount(1)->assertJsonFragment(['custom' => true]);
    }
}
