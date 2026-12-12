<?php

namespace Database\Seeders;

use App\Models\Chamber;
use App\Models\Client;
use App\Models\Court;
use App\Models\CourtUsage;
use App\Models\DailyNote;
use App\Models\Draft;
use App\Models\DraftTemplate;
use App\Models\Expense;
use App\Models\Hearing;
use App\Models\Lawyer;
use App\Models\LegalCase;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Task;
use App\Models\User;
use App\Services\DraftRenderer;
use App\Services\HearingService;
use App\Support\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** A ready-to-explore demo chamber. Log in as demo@casediary.test / password. */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('email', 'demo@casediary.test')->exists()) {
            return;
        }

        $chamber = Chamber::create([
            'name' => 'রহমান ল চেম্বার',
            'name_en' => 'Rahman Law Chamber',
            'owner_name' => 'অ্যাডভোকেট মো. আব্দুর রহমান',
            'phone' => '01711000000',
            'email' => 'demo@casediary.test',
            'address' => 'কক্ষ নং ২১৫, আইনজীবী সমিতি ভবন, জজ কোর্ট, ঢাকা',
            'bar_association' => 'ঢাকা আইনজীবী সমিতি',
            'status' => 'active',
            'settings' => ['sms_reminders' => true, 'reminder_days_before' => 3, 'reminder_one_day' => true, 'result_message' => true],
        ]);
        if ($plan = Plan::where('type', 'yearly')->first()) {
            $chamber->applyPlan($plan);
        }

        Tenant::run($chamber, function () use ($chamber) {
            $owner = User::create(['chamber_id' => $chamber->id, 'name' => 'অ্যাডভোকেট মো. আব্দুর রহমান', 'email' => 'demo@casediary.test', 'phone' => '01711000000', 'role' => 'owner', 'designation' => 'Advocate', 'password' => 'password', 'is_active' => true]);
            $junior = User::create(['chamber_id' => $chamber->id, 'name' => 'অ্যাডভোকেট নুসরাত জাহান', 'email' => 'junior@casediary.test', 'phone' => '01711000001', 'role' => 'junior', 'designation' => 'Junior Advocate', 'password' => 'password', 'is_active' => true]);
            User::create(['chamber_id' => $chamber->id, 'name' => 'মো. করিম (মুন্সি)', 'email' => 'clerk@casediary.test', 'phone' => '01711000002', 'role' => 'clerk', 'designation' => 'Munshi', 'password' => 'password', 'is_active' => true]);
            User::create(['chamber_id' => $chamber->id, 'name' => 'সালমা আক্তার', 'email' => 'accounts@casediary.test', 'phone' => '01711000003', 'role' => 'accountant', 'designation' => 'Accountant', 'password' => 'password', 'is_active' => true]);
            auth()->setUser($owner);

            $clients = collect([
                ['মো. জাহাঙ্গীর আলম', 'মৃত আব্দুল হক', '01812345671', 'মিরপুর-১০, ঢাকা'],
                ['রাশেদা বেগম', 'মো. সিরাজুল ইসলাম', '01912345672', 'মোহাম্মদপুর, ঢাকা'],
                ['মো. শফিকুল ইসলাম', 'আলী আকবর', '01712345673', 'সাভার, ঢাকা'],
                ['তানভীর আহমেদ', 'মো. নুরুল আমিন', '01612345674', 'উত্তরা, ঢাকা'],
                ['মোসা. ফাতেমা খাতুন', 'মো. রফিক উদ্দিন', '01512345675', 'নারায়ণগঞ্জ সদর'],
                ['আব্দুল করিম ব্যাপারী', 'মৃত হাশেম ব্যাপারী', '01312345676', 'কেরানীগঞ্জ, ঢাকা'],
                ['সুমন চন্দ্র দাস', 'অনিল চন্দ্র দাস', '01412345677', 'পুরান ঢাকা'],
                ['মেসার্স আল-আমিন ট্রেডার্স', null, '01812345678', 'মতিঝিল, ঢাকা'],
            ])->map(fn ($c) => Client::create(['name' => $c[0], 'father_name' => $c[1], 'mobile' => $c[2], 'whatsapp' => $c[2], 'address' => $c[3], 'sms_enabled' => true, 'whatsapp_enabled' => true, 'portal_enabled' => true]));

            $court = fn (string $like) => Court::where('name_bn', 'like', $like)->first();
            $courts = [
                $court('যুগ্ম জেলা ও দায়রা জজ আদালত, ঢাকা') ?? $court('১ম যুগ্ম জেলা ও দায়রা জজ আদালত, ঢাকা'),
                $court('১ম সিনিয়র সহকারী জজ আদালত, ঢাকা'),
                $court('চীফ মেট্রোপলিটন ম্যাজিস্ট্রেট আদালত, ঢাকা'),
                $court('১ম নারী ও শিশু নির্যাতন দমন ট্রাইব্যুনাল, ঢাকা'),
                $court('পারিবারিক আদালত, ঢাকা'),
                $court('অর্থঋণ আদালত, ঢাকা'),
                $court('১ম অতিরিক্ত জেলা ও দায়রা জজ আদালত, ঢাকা'),
                $court('জেলা ও দায়রা জজ আদালত, নারায়ণগঞ্জ'),
            ];

            $cases = [
                ['দেওয়ানী মোকদ্দমা', '১২৩/২০২৫', 'দেওয়ানী কার্যবিধি, বণ্টন', 'plaintiff', 0, 1, 'running', 60000, 'সাক্ষী'],
                ['দেওয়ানী মোকদ্দমা', '৪৫/২০২৬', 'নির্দিষ্ট প্রতিকার আইন, ধারা ৪২', 'defendant', 1, 2, 'running', 40000, 'জবাব দাখিল'],
                ['সি.আর. মামলা', '৮৭৬/২০২৬', 'এন.আই. অ্যাক্ট, ধারা ১৩৮', 'plaintiff', 2, 3, 'running', 25000, 'হাজিরা'],
                ['নারী ও শিশু মামলা', '২১০/২০২৫', 'নারী ও শিশু নির্যাতন দমন আইন, ধারা ১১(গ)', 'defendant', 3, 4, 'running', 50000, 'অভিযোগ গঠন'],
                ['পারিবারিক মোকদ্দমা', '৩৩/২০২৬', 'দেনমোহর ও খোরপোষ', 'plaintiff', 4, 5, 'running', 20000, 'আপোষ'],
                ['অর্থঋণ মোকদ্দমা', '১৫/২০২৪', 'অর্থঋণ আদালত আইন, ২০০৩', 'defendant', 5, 6, 'order', 80000, 'রায়'],
                ['ফৌজদারী আপীল', '৫৬/২০২৫', 'দণ্ডবিধি, ধারা ৩২৩/৩৭৯', 'plaintiff', 6, 7, 'running', 35000, 'শুনানি'],
                ['দেওয়ানী মোকদ্দমা', '৯৯/২০২৩', 'ঘোষণামূলক ডিক্রি', 'plaintiff', 7, 8, 'won', 70000, 'রায়'],
                ['জি.আর. মামলা', '৩৪৫/২০২৬', 'দণ্ডবিধি, ধারা ৪২০/৪০৬', 'defendant', 0, 3, 'running', 30000, 'জামিন শুনানি'],
                ['দেওয়ানী মোকদ্দমা', '২০১/২০২৬', 'অস্থায়ী নিষেধাজ্ঞা', 'plaintiff', 1, 1, 'running', 45000, 'অস্থায়ী নিষেধাজ্ঞা শুনানি'],
            ];

            $hearings = app(HearingService::class);
            $today = Carbon::today();
            // Offsets for the next hearing date of each case (some today, tomorrow and in the past for "update pending").
            $nextOffsets = [0, 1, 0, 3, 7, null, -2, null, 1, 12];

            foreach ($cases as $i => [$type, $no, $law, $side, $clientIdx, $courtIdx, $status, $fee, $purpose]) {
                $client = $clients[$clientIdx];
                $courtModel = $courts[$courtIdx - 1] ?? null;
                $case = LegalCase::create([
                    'client_id' => $client->id,
                    'court_id' => $courtModel?->id,
                    'assigned_to' => $i % 3 === 0 ? $junior->id : $owner->id,
                    'case_no' => $no,
                    'case_type' => $type,
                    'section_law' => $law,
                    'client_side' => $side,
                    'first_party' => $side === 'plaintiff' ? $client->name : 'মো. হারুন অর রশিদ গং',
                    'second_party' => $side === 'plaintiff' ? 'মো. হারুন অর রশিদ গং' : $client->name,
                    'opposite_lawyer' => 'অ্যাডভোকেট কামরুল হাসান',
                    'filing_date' => $today->copy()->subMonths(6 + $i)->toDateString(),
                    'status' => $status,
                    'agreed_fee' => $fee,
                    'description' => 'ডেমো মামলা: '.$type.' — '.$law,
                ]);
                $case->logEvent('created', __('Case created'), null, $case->filing_date);
                if ($courtModel) {
                    CourtUsage::updateOrCreate(['chamber_id' => $chamber->id, 'court_id' => $courtModel->id], ['uses' => 3 + $i, 'last_used_at' => now()]);
                }

                // Two finished hearings in the past
                $prev = null;
                foreach ([[-60, 'হাজিরা', 'হাজিরা দেওয়া হয়েছে, পরবর্তী তারিখ ধার্য।'], [-30, 'শুনানি', 'আংশিক শুনানি হয়েছে।']] as [$days, $p, $result]) {
                    $h = Hearing::create(['chamber_id' => $chamber->id, 'legal_case_id' => $case->id, 'hearing_date' => $today->copy()->addDays($days - $i)->toDateString(), 'purpose' => $p, 'result' => $result, 'status' => 'done', 'previous_hearing_id' => $prev?->id, 'result_at' => now(), 'updated_by' => $owner->id]);
                    $prev?->update(['next_hearing_id' => $h->id]);
                    $prev = $h;
                }

                $offset = $nextOffsets[$i];
                if ($offset !== null && $status === 'running') {
                    $next = $hearings->create($case, ['hearing_date' => $today->copy()->addDays($offset)->toDateString(), 'hearing_time' => $i % 2 ? '10:30' : null, 'purpose' => $purpose], $prev);
                    $prev->update(['next_hearing_id' => $next->id]);
                } else {
                    $case->refreshNextHearing();
                }

                // Payments
                $paid = (int) round($fee * [0.5, 0.3, 1, 0.4, 0.25, 0.6, 0.5, 1, 0.2, 0][$i] / 1000) * 1000;
                if ($paid > 0) {
                    Payment::create(['legal_case_id' => $case->id, 'client_id' => $client->id, 'received_by' => $owner->id, 'amount' => (int) ($paid * 0.6), 'method' => 'cash', 'paid_at' => $today->copy()->subDays(40 + $i)->toDateString(), 'note' => 'অগ্রিম']);
                    Payment::create(['legal_case_id' => $case->id, 'client_id' => $client->id, 'received_by' => $owner->id, 'amount' => $paid - (int) ($paid * 0.6), 'method' => $i % 2 ? 'bkash' : 'cash', 'paid_at' => $today->copy()->subDays(5 + $i)->toDateString()]);
                }
                Expense::create(['legal_case_id' => $case->id, 'created_by' => $owner->id, 'category' => ['court_fee', 'stamp', 'copy', 'travel'][$i % 4], 'amount' => 300 + 150 * $i, 'spent_at' => $today->copy()->subDays(10 + $i)->toDateString(), 'note' => 'ডেমো খরচ']);
            }

            $firstCase = LegalCase::orderBy('id')->first();
            Task::create(['legal_case_id' => $firstCase->id, 'assigned_to' => $junior->id, 'created_by' => $owner->id, 'title' => 'সাক্ষীর তালিকা প্রস্তুত করা', 'due_date' => $today->toDateString(), 'priority' => 'high']);
            Task::create(['assigned_to' => $owner->id, 'created_by' => $owner->id, 'title' => 'জাবেদা নকল তুলতে হবে', 'due_date' => $today->copy()->addDay()->toDateString(), 'priority' => 'normal']);
            Task::create(['assigned_to' => $owner->id, 'created_by' => $owner->id, 'title' => 'বার সমিতির চাঁদা জমা', 'due_date' => $today->copy()->subDay()->toDateString(), 'priority' => 'low', 'is_done' => true, 'done_at' => now()]);
            DailyNote::create(['user_id' => $owner->id, 'note_date' => $today->toDateString(), 'body' => 'আজ ১০:৩০-এ জজ কোর্টে ২টি শুনানি। মক্কেল জাহাঙ্গীর সাহেবকে দলিলের মূল কপি আনতে বলা হয়েছে।', 'legal_case_id' => $firstCase->id]);
            DailyNote::create(['user_id' => $owner->id, 'note_date' => $today->copy()->subDay()->toDateString(), 'body' => 'অর্থঋণ মামলার রায়ের নকলের জন্য আবেদন করা হয়েছে।']);

            foreach ([
                ['অ্যাডভোকেট কামরুল হাসান', 'ঢাকা আইনজীবী সমিতি', '01711223344', 'জজ কোর্ট, ঢাকা'],
                ['অ্যাডভোকেট শামীমা নাসরিন', 'ঢাকা আইনজীবী সমিতি', '01811223344', 'সিএমএম কোর্ট, ঢাকা'],
                ['অ্যাডভোকেট রফিকুল ইসলাম', 'নারায়ণগঞ্জ জেলা আইনজীবী সমিতি', '01911223344', 'জজ কোর্ট, নারায়ণগঞ্জ'],
            ] as [$name, $bar, $mobile, $court]) {
                Lawyer::create(['name' => $name, 'bar_association' => $bar, 'mobile' => $mobile, 'practice_court' => $court]);
            }

            if ($template = DraftTemplate::where('name', 'হাজিরা')->first()) {
                Draft::create(['legal_case_id' => $firstCase->id, 'draft_template_id' => $template->id, 'created_by' => $owner->id, 'title' => 'হাজিরা — '.$firstCase->case_no,
                    'body' => app(DraftRenderer::class)->render($template->body, $firstCase, $owner)]);
            }
            auth()->forgetUser();
        });
    }
}
