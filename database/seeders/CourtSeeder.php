<?php

namespace Database\Seeders;

use App\Models\Court;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Bangladesh court list: Supreme Court, national tribunals, metropolitan courts and the
 * standard set of civil, criminal and special courts for each of the 64 districts.
 * Chambers can add their own courts (e.g. upazila "chouki" courts) from the app.
 */
class CourtSeeder extends Seeder
{
    /** division_en => [division_bn, [district_en => district_bn]] */
    public const DIVISIONS = [
        'Dhaka' => ['ঢাকা', [
            'Dhaka' => 'ঢাকা', 'Gazipur' => 'গাজীপুর', 'Narayanganj' => 'নারায়ণগঞ্জ', 'Narsingdi' => 'নরসিংদী', 'Manikganj' => 'মানিকগঞ্জ',
            'Munshiganj' => 'মুন্সিগঞ্জ', 'Faridpur' => 'ফরিদপুর', 'Gopalganj' => 'গোপালগঞ্জ', 'Madaripur' => 'মাদারীপুর', 'Shariatpur' => 'শরীয়তপুর',
            'Rajbari' => 'রাজবাড়ী', 'Tangail' => 'টাঙ্গাইল', 'Kishoreganj' => 'কিশোরগঞ্জ',
        ]],
        'Chattogram' => ['চট্টগ্রাম', [
            'Chattogram' => 'চট্টগ্রাম', "Cox's Bazar" => 'কক্সবাজার', 'Rangamati' => 'রাঙ্গামাটি', 'Bandarban' => 'বান্দরবান', 'Khagrachhari' => 'খাগড়াছড়ি',
            'Feni' => 'ফেনী', 'Noakhali' => 'নোয়াখালী', 'Lakshmipur' => 'লক্ষ্মীপুর', 'Cumilla' => 'কুমিল্লা', 'Brahmanbaria' => 'ব্রাহ্মণবাড়িয়া', 'Chandpur' => 'চাঁদপুর',
        ]],
        'Rajshahi' => ['রাজশাহী', [
            'Rajshahi' => 'রাজশাহী', 'Natore' => 'নাটোর', 'Naogaon' => 'নওগাঁ', 'Chapai Nawabganj' => 'চাঁপাইনবাবগঞ্জ', 'Pabna' => 'পাবনা',
            'Sirajganj' => 'সিরাজগঞ্জ', 'Bogura' => 'বগুড়া', 'Joypurhat' => 'জয়পুরহাট',
        ]],
        'Khulna' => ['খুলনা', [
            'Khulna' => 'খুলনা', 'Bagerhat' => 'বাগেরহাট', 'Satkhira' => 'সাতক্ষীরা', 'Jashore' => 'যশোর', 'Narail' => 'নড়াইল', 'Magura' => 'মাগুরা',
            'Jhenaidah' => 'ঝিনাইদহ', 'Kushtia' => 'কুষ্টিয়া', 'Chuadanga' => 'চুয়াডাঙ্গা', 'Meherpur' => 'মেহেরপুর',
        ]],
        'Barishal' => ['বরিশাল', [
            'Barishal' => 'বরিশাল', 'Bhola' => 'ভোলা', 'Patuakhali' => 'পটুয়াখালী', 'Barguna' => 'বরগুনা', 'Pirojpur' => 'পিরোজপুর', 'Jhalokathi' => 'ঝালকাঠি',
        ]],
        'Sylhet' => ['সিলেট', [
            'Sylhet' => 'সিলেট', 'Moulvibazar' => 'মৌলভীবাজার', 'Habiganj' => 'হবিগঞ্জ', 'Sunamganj' => 'সুনামগঞ্জ',
        ]],
        'Rangpur' => ['রংপুর', [
            'Rangpur' => 'রংপুর', 'Dinajpur' => 'দিনাজপুর', 'Thakurgaon' => 'ঠাকুরগাঁও', 'Panchagarh' => 'পঞ্চগড়', 'Nilphamari' => 'নীলফামারী',
            'Lalmonirhat' => 'লালমনিরহাট', 'Kurigram' => 'কুড়িগ্রাম', 'Gaibandha' => 'গাইবান্ধা',
        ]],
        'Mymensingh' => ['ময়মনসিংহ', [
            'Mymensingh' => 'ময়মনসিংহ', 'Jamalpur' => 'জামালপুর', 'Sherpur' => 'শেরপুর', 'Netrokona' => 'নেত্রকোণা',
        ]],
    ];

    /** Bigger districts get more numbered courts of the same kind. */
    protected const LARGE = ['Dhaka', 'Chattogram', 'Gazipur', 'Narayanganj', 'Cumilla', 'Mymensingh', 'Rajshahi', 'Khulna', 'Sylhet', 'Bogura', 'Rangpur', 'Barishal', 'Jashore', 'Tangail', 'Noakhali', 'Faridpur', 'Kishoreganj', 'Dinajpur', 'Brahmanbaria', "Cox's Bazar", 'Narsingdi', 'Pabna', 'Sirajganj', 'Kushtia', 'Chandpur'];

    protected const XL = ['Dhaka' => 3, 'Chattogram' => 2];

    /** Metropolitan areas (city corporations with metropolitan courts). */
    protected const METRO = [
        'Dhaka' => ['ঢাকা', true], 'Chattogram' => ['চট্টগ্রাম', true], 'Rajshahi' => ['রাজশাহী', true], 'Khulna' => ['খুলনা', true],
        'Sylhet' => ['সিলেট', true], 'Barishal' => ['বরিশাল', true], 'Rangpur' => ['রংপুর', false], 'Gazipur' => ['গাজীপুর', false],
    ];

    protected array $rows = [];

    protected int $sort = 0;

    public function run(): void
    {
        if (Court::whereNull('chamber_id')->exists()) {
            return;
        }

        $this->supremeAndNational();
        $this->metropolitan();
        $this->divisional();
        foreach (self::DIVISIONS as $divEn => [$divBn, $districts]) {
            foreach ($districts as $distEn => $distBn) {
                $this->district($divEn, $divBn, $distEn, $distBn);
            }
        }

        foreach (array_chunk($this->rows, 300) as $chunk) {
            DB::table('courts')->insert($chunk);
        }
    }

    protected function add(string $category, string $bn, string $en, ?string $divEn = null, ?string $divBn = null, ?string $distEn = null, ?string $distBn = null): void
    {
        $now = now();
        $this->rows[] = [
            'chamber_id' => null,
            'category' => $category,
            'division' => $divBn,
            'division_en' => $divEn,
            'district' => $distBn,
            'district_en' => $distEn,
            'name_bn' => $bn,
            'name_en' => $en,
            'search_text' => mb_strtolower(implode(' ', array_filter([$bn, $en, $distBn, $distEn, $divBn, $divEn]))),
            'sort' => ++$this->sort,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    protected static function bnOrdinal(int $n): string
    {
        return [1 => '১ম', 2 => '২য়', 3 => '৩য়', 4 => '৪র্থ', 5 => '৫ম', 6 => '৬ষ্ঠ', 7 => '৭ম', 8 => '৮ম', 9 => '৯ম', 10 => '১০ম', 11 => '১১তম', 12 => '১২তম', 13 => '১৩তম', 14 => '১৪তম', 15 => '১৫তম'][$n] ?? $n.'তম';
    }

    protected static function enOrdinal(int $n): string
    {
        $s = ['th', 'st', 'nd', 'rd'];
        $v = $n % 100;

        return $n.($s[($v - 20) % 10] ?? $s[$v] ?? $s[0]);
    }

    /** Add "1st ...", "2nd ..." variants, or a single court when $count is 1. */
    protected function numbered(int $count, string $category, string $bn, string $en, ...$place): void
    {
        if ($count <= 1) {
            $this->add($category, $bn, $en, ...$place);

            return;
        }
        for ($i = 1; $i <= $count; $i++) {
            $this->add($category, self::bnOrdinal($i).' '.$bn, self::enOrdinal($i).' '.$en, ...$place);
        }
    }

    protected function supremeAndNational(): void
    {
        $this->add('supreme', 'বাংলাদেশ সুপ্রীম কোর্ট, আপীল বিভাগ', 'Supreme Court of Bangladesh, Appellate Division');
        $this->add('supreme', 'বাংলাদেশ সুপ্রীম কোর্ট, হাইকোর্ট বিভাগ', 'Supreme Court of Bangladesh, High Court Division');
        $this->add('supreme', 'হাইকোর্ট বিভাগ, রীট বেঞ্চ', 'High Court Division, Writ Bench');
        $this->add('supreme', 'হাইকোর্ট বিভাগ, ফৌজদারী মোশন বেঞ্চ', 'High Court Division, Criminal Motion Bench');
        $this->add('supreme', 'হাইকোর্ট বিভাগ, দেওয়ানী রিভিশন বেঞ্চ', 'High Court Division, Civil Revision Bench');
        $this->add('supreme', 'হাইকোর্ট বিভাগ, জামিন বেঞ্চ', 'High Court Division, Bail Bench');
        $this->add('supreme', 'হাইকোর্ট বিভাগ, কোম্পানি বেঞ্চ', 'High Court Division, Company Bench');
        $this->add('supreme', 'হাইকোর্ট বিভাগ, এডমিরালটি বেঞ্চ', 'High Court Division, Admiralty Bench');

        $d = ['Dhaka', 'ঢাকা', 'Dhaka', 'ঢাকা'];
        $this->add('tribunal', 'আন্তর্জাতিক অপরাধ ট্রাইব্যুনাল', 'International Crimes Tribunal', ...$d);
        $this->add('tribunal', 'প্রশাসনিক আপীল ট্রাইব্যুনাল', 'Administrative Appellate Tribunal', ...$d);
        $this->add('tribunal', 'শ্রম আপীল ট্রাইব্যুনাল', 'Labour Appellate Tribunal', ...$d);
        $this->add('tribunal', 'কাস্টমস, এক্সাইজ ও ভ্যাট আপীল ট্রাইব্যুনাল', 'Customs, Excise and VAT Appellate Tribunal', ...$d);
        $this->add('tribunal', 'কর আপীল ট্রাইব্যুনাল', 'Taxes Appellate Tribunal', ...$d);
        $this->add('tribunal', 'পরিবেশ আপীল আদালত', 'Environment Appellate Court', ...$d);
        $this->add('tribunal', 'নির্বাচনী ট্রাইব্যুনাল', 'Election Tribunal', ...$d);
    }

    protected function metropolitan(): void
    {
        foreach (self::METRO as $en => [$bn, $hasSessions]) {
            $div = $this->divisionOf($en);
            $place = [$div[0], $div[1], $en, $bn];
            $big = $en === 'Dhaka' ? 8 : ($en === 'Chattogram' ? 4 : 1);
            if ($hasSessions) {
                $this->add('metropolitan', 'মহানগর দায়রা জজ আদালত, '.$bn, 'Metropolitan Sessions Judge Court, '.$en, ...$place);
                $this->numbered($big, 'metropolitan', 'অতিরিক্ত মহানগর দায়রা জজ আদালত, '.$bn, 'Additional Metropolitan Sessions Judge Court, '.$en, ...$place);
                $this->numbered(min($big, 4), 'metropolitan', 'যুগ্ম মহানগর দায়রা জজ আদালত, '.$bn, 'Joint Metropolitan Sessions Judge Court, '.$en, ...$place);
            }
            $this->add('metropolitan', 'চীফ মেট্রোপলিটন ম্যাজিস্ট্রেট আদালত, '.$bn, 'Chief Metropolitan Magistrate Court, '.$en, ...$place);
            $this->numbered(min($big, 4), 'metropolitan', 'অতিরিক্ত চীফ মেট্রোপলিটন ম্যাজিস্ট্রেট আদালত, '.$bn, 'Additional Chief Metropolitan Magistrate Court, '.$en, ...$place);
            $this->numbered(max(2, $big + 2), 'metropolitan', 'মেট্রোপলিটন ম্যাজিস্ট্রেট আদালত, '.$bn, 'Metropolitan Magistrate Court, '.$en, ...$place);
        }
    }

    protected function divisional(): void
    {
        foreach (self::DIVISIONS as $divEn => [$divBn]) {
            $place = [$divEn, $divBn, $divEn, $divBn];
            $this->add('tribunal', 'সাইবার ট্রাইব্যুনাল, '.$divBn, 'Cyber Tribunal, '.$divEn, ...$place);
            $this->add('tribunal', 'বিভাগীয় স্পেশাল জজ আদালত, '.$divBn, 'Divisional Special Judge Court, '.$divEn, ...$place);
            $this->add('tribunal', 'সন্ত্রাস বিরোধী বিশেষ ট্রাইব্যুনাল, '.$divBn, 'Anti-Terrorism Special Tribunal, '.$divEn, ...$place);
            $this->add('tribunal', 'পরিবেশ আদালত, '.$divBn, 'Environment Court, '.$divEn, ...$place);
            $this->add('tribunal', 'দেউলিয়া আদালত, '.$divBn, 'Bankruptcy Court, '.$divEn, ...$place);
            $this->numbered(in_array($divEn, ['Dhaka', 'Chattogram'], true) ? 3 : 1, 'tribunal', 'প্রশাসনিক ট্রাইব্যুনাল, '.$divBn, 'Administrative Tribunal, '.$divEn, ...$place);
            $this->numbered($divEn === 'Dhaka' ? 3 : ($divEn === 'Chattogram' ? 2 : 1), 'tribunal', 'শ্রম আদালত, '.$divBn, 'Labour Court, '.$divEn, ...$place);
            $this->add('tribunal', 'দ্রুত বিচার ট্রাইব্যুনাল, '.$divBn, 'Speedy Trial Tribunal, '.$divEn, ...$place);
        }
    }

    protected function district(string $divEn, string $divBn, string $en, string $bn): void
    {
        $place = [$divEn, $divBn, $en, $bn];
        $n = self::XL[$en] ?? (in_array($en, self::LARGE, true) ? 2 : 1);
        $m = fn (int $small, int $large, int $xl) => self::XL[$en] ?? null ? $xl : (in_array($en, self::LARGE, true) ? $large : $small);

        // Civil and sessions
        $this->add('district', 'জেলা ও দায়রা জজ আদালত, '.$bn, 'District and Sessions Judge Court, '.$en, ...$place);
        $this->numbered($m(2, 4, 10), 'district', 'অতিরিক্ত জেলা ও দায়রা জজ আদালত, '.$bn, 'Additional District and Sessions Judge Court, '.$en, ...$place);
        $this->numbered($m(2, 3, 6), 'district', 'যুগ্ম জেলা ও দায়রা জজ আদালত, '.$bn, 'Joint District and Sessions Judge Court, '.$en, ...$place);
        $this->numbered($m(2, 3, 6), 'district', 'সিনিয়র সহকারী জজ আদালত, '.$bn, 'Senior Assistant Judge Court, '.$en, ...$place);
        $this->numbered($m(1, 2, 4), 'district', 'সহকারী জজ আদালত, '.$bn, 'Assistant Judge Court, '.$en, ...$place);
        $this->add('district', 'সদর সিনিয়র সহকারী জজ আদালত, '.$bn, 'Sadar Senior Assistant Judge Court, '.$en, ...$place);
        $this->add('district', 'অর্থঋণ আদালত, '.$bn, 'Artha Rin Adalat (Money Loan Court), '.$en, ...$place);
        $this->add('district', 'পারিবারিক আদালত, '.$bn, 'Family Court, '.$en, ...$place);
        $this->add('district', 'ভূমি জরিপ ট্রাইব্যুনাল, '.$bn, 'Land Survey Tribunal, '.$en, ...$place);
        $this->add('district', 'স্পেশাল জজ আদালত, '.$bn, 'Special Judge Court (Anti-Corruption), '.$en, ...$place);
        $this->add('district', 'শিশু আদালত, '.$bn, "Children's Court, ".$en, ...$place);
        $this->add('district', 'অর্পিত সম্পত্তি প্রত্যর্পণ ট্রাইব্যুনাল, '.$bn, 'Vested Property Return Tribunal, '.$en, ...$place);

        // Tribunals
        $this->numbered($m(1, 2, 9), 'tribunal', 'নারী ও শিশু নির্যাতন দমন ট্রাইব্যুনাল, '.$bn, 'Nari O Shishu Nirjatan Daman Tribunal, '.$en, ...$place);
        $this->add('tribunal', 'দ্রুত বিচার ট্রাইব্যুনাল, '.$bn, 'Speedy Trial Tribunal, '.$en, ...$place);
        $this->add('tribunal', 'বিশেষ ট্রাইব্যুনাল, '.$bn, 'Special Tribunal, '.$en, ...$place);
        $this->add('tribunal', 'মানব পাচার অপরাধ দমন ট্রাইব্যুনাল, '.$bn, 'Human Trafficking Offence Suppression Tribunal, '.$en, ...$place);

        // Magistracy
        $this->add('magistrate', 'চীফ জুডিসিয়াল ম্যাজিস্ট্রেট আদালত, '.$bn, 'Chief Judicial Magistrate Court, '.$en, ...$place);
        $this->numbered($n, 'magistrate', 'অতিরিক্ত চীফ জুডিসিয়াল ম্যাজিস্ট্রেট আদালত, '.$bn, 'Additional Chief Judicial Magistrate Court, '.$en, ...$place);
        $this->numbered($m(2, 4, 8), 'magistrate', 'সিনিয়র জুডিসিয়াল ম্যাজিস্ট্রেট আদালত, '.$bn, 'Senior Judicial Magistrate Court, '.$en, ...$place);
        $this->numbered($m(2, 3, 6), 'magistrate', 'জুডিসিয়াল ম্যাজিস্ট্রেট আদালত, '.$bn, 'Judicial Magistrate Court, '.$en, ...$place);
        $this->add('magistrate', 'আমলী আদালত, '.$bn, 'Amli Adalat (Cognizance Court), '.$en, ...$place);
        $this->add('magistrate', 'নির্বাহী ম্যাজিস্ট্রেট আদালত, '.$bn, 'Executive Magistrate Court, '.$en, ...$place);
        $this->add('magistrate', 'মোবাইল কোর্ট, '.$bn, 'Mobile Court, '.$en, ...$place);
        $this->add('magistrate', 'অতিরিক্ত জেলা ম্যাজিস্ট্রেট আদালত, '.$bn, 'Additional District Magistrate Court, '.$en, ...$place);
        $this->add('magistrate', 'জেলা প্রশাসক (রাজস্ব) আদালত, '.$bn, 'Deputy Commissioner (Revenue) Court, '.$en, ...$place);
        $this->add('magistrate', 'অতিরিক্ত জেলা প্রশাসক (রাজস্ব) আদালত, '.$bn, 'Additional Deputy Commissioner (Revenue) Court, '.$en, ...$place);
    }

    protected function divisionOf(string $districtEn): array
    {
        foreach (self::DIVISIONS as $divEn => [$divBn, $districts]) {
            if (isset($districts[$districtEn])) {
                return [$divEn, $divBn];
            }
        }

        return [null, null];
    }
}
