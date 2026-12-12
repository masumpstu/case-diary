<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Court;
use App\Models\LegalCase;
use App\Services\HearingService;
use App\Services\SpreadsheetService;
use App\Support\Bangla;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

class ImportController extends Controller
{
    public const COLUMNS = [
        'clients' => ['name', 'father_name', 'mobile', 'whatsapp', 'nid', 'email', 'address'],
        'cases' => ['case_no', 'case_type', 'section_law', 'court', 'client_name', 'client_mobile', 'client_side', 'first_party', 'second_party', 'opposite_lawyer', 'filing_date', 'status', 'agreed_fee', 'next_hearing_date', 'purpose'],
    ];

    public function index()
    {
        return view('app.import', ['columns' => self::COLUMNS]);
    }

    public function template(string $type, SpreadsheetService $sheet)
    {
        abort_unless(isset(self::COLUMNS[$type]), 404);
        $sample = $type === 'clients'
            ? [['মোঃ রহিম উদ্দিন', 'মোঃ করিম উদ্দিন', '01711000000', '01711000000', '1234567890', '', 'মিরপুর, ঢাকা']]
            : [['১২৩/২০২৬', 'দেওয়ানী মামলা', 'ধারা ৪২', 'যুগ্ম জেলা জজ আদালত, ঢাকা', 'মোঃ রহিম উদ্দিন', '01711000000', 'plaintiff', 'মোঃ রহিম উদ্দিন', 'আব্দুল জব্বার', 'অ্যাড. কামাল', '2026-01-15', 'running', '20000', today()->addDays(7)->toDateString(), 'হাজিরা']];

        return $sheet->download($type.'-template.xlsx', self::COLUMNS[$type], $sample);
    }

    public function import(Request $request, string $type, SpreadsheetService $sheet, HearingService $hearings)
    {
        abort_unless(isset(self::COLUMNS[$type]), 404);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']]);
        $rows = $sheet->read($request->file('file')->getRealPath());
        $created = 0;
        $skipped = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $i => $row) {
                $line = $i + 2;
                if ($type === 'clients') {
                    $mobile = Bangla::localMobile((string) ($row['mobile'] ?? ''));
                    if (empty($row['name']) || ! Bangla::msisdn($mobile)) {
                        $skipped[] = $line;

                        continue;
                    }
                    Client::firstOrCreate(['mobile' => $mobile, 'name' => $row['name']], [
                        'father_name' => $row['father_name'] ?? null,
                        'whatsapp' => Bangla::msisdn((string) ($row['whatsapp'] ?? '')) ? Bangla::localMobile((string) $row['whatsapp']) : null,
                        'nid' => isset($row['nid']) ? (string) $row['nid'] : null,
                        'email' => $row['email'] ?? null,
                        'address' => $row['address'] ?? null,
                    ]);
                    $created++;

                    continue;
                }

                if (empty($row['case_no'])) {
                    $skipped[] = $line;

                    continue;
                }
                if (! Tenant::get()->canAddCase()) {
                    $skipped[] = $line;

                    continue;
                }
                $client = null;
                $mobile = Bangla::localMobile((string) ($row['client_mobile'] ?? ''));
                if (Bangla::msisdn($mobile)) {
                    $client = Client::firstOrCreate(['mobile' => $mobile], ['name' => $row['client_name'] ?: $mobile]);
                } elseif (! empty($row['client_name'])) {
                    $client = Client::where('name', $row['client_name'])->first();
                }
                $courtText = trim((string) ($row['court'] ?? ''));
                $court = $courtText !== '' ? Court::where('name_bn', $courtText)->orWhere('name_en', $courtText)->first() : null;
                if (! $court && $courtText !== '') {
                    $first = trim(explode(',', $courtText)[0]);
                    $court = Court::where('name_bn', $first)->orWhere('name_en', $first)->first();
                }
                $status = array_key_exists((string) ($row['status'] ?? ''), LegalCase::STATUSES) ? $row['status'] : 'running';
                $case = LegalCase::create([
                    'client_id' => $client?->id,
                    'case_no' => (string) $row['case_no'],
                    'case_type' => $row['case_type'] ?? null,
                    'section_law' => $row['section_law'] ?? null,
                    'court_id' => $court?->id,
                    'court_name' => $court?->label() ?? ($courtText ?: null),
                    'client_side' => array_key_exists((string) ($row['client_side'] ?? ''), LegalCase::SIDES) ? $row['client_side'] : null,
                    'first_party' => $row['first_party'] ?? null,
                    'second_party' => $row['second_party'] ?? null,
                    'opposite_lawyer' => $row['opposite_lawyer'] ?? null,
                    'filing_date' => $this->date($row['filing_date'] ?? null),
                    'status' => $status,
                    'agreed_fee' => is_numeric(Bangla::toEn((string) ($row['agreed_fee'] ?? ''))) ? (float) Bangla::toEn((string) $row['agreed_fee']) : 0,
                ]);
                $case->logEvent('created', __('Case imported'));
                if ($next = $this->date($row['next_hearing_date'] ?? null)) {
                    $hearings->create($case, ['hearing_date' => $next, 'purpose' => $row['purpose'] ?? null]);
                }
                $created++;
            }
            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();

            return back()->with('error', __('Import failed').': '.$e->getMessage());
        }

        $msg = __(':count rows imported.', ['count' => num($created)]);
        if ($skipped) {
            $msg .= ' '.__('Skipped rows').': '.num(implode(', ', array_slice($skipped, 0, 30)));
        }

        return back()->with('success', $msg);
    }

    protected function date($value): ?string
    {
        if (! $value) {
            return null;
        }
        try {
            return Carbon::parse(Bangla::toEn((string) $value))->toDateString();
        } catch (Throwable) {
            return null;
        }
    }
}
