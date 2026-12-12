<?php

namespace Database\Seeders;

use App\Models\Holiday;
use Illuminate\Database\Seeder;

/**
 * Bangladesh public holidays for 2026 and 2027. Religious holidays depend on the moon,
 * so they are marked approximate: the super admin should confirm them against the
 * government gazette and edit the dates under Admin → Holidays.
 */
class HolidaySeeder extends Seeder
{
    public function run(): void
    {
        $fixed = [
            ['02-21', null, 'শহীদ দিবস ও আন্তর্জাতিক মাতৃভাষা দিবস', 'Shaheed Day and International Mother Language Day'],
            ['03-26', null, 'স্বাধীনতা ও জাতীয় দিবস', 'Independence and National Day'],
            ['04-14', null, 'বাংলা নববর্ষ (পহেলা বৈশাখ)', 'Bangla New Year (Pohela Boishakh)'],
            ['05-01', null, 'মে দিবস', 'May Day'],
            ['08-05', null, 'জুলাই গণঅভ্যুত্থান দিবস', 'July Mass Uprising Day'],
            ['12-16', null, 'বিজয় দিবস', 'Victory Day'],
            ['12-25', null, 'যিশু খ্রিস্টের জন্মদিন (বড়দিন)', 'Christmas Day'],
        ];

        // [start, end, bn, en] — approximate (moon sighting / lunar calendar)
        $lunar = [
            2026 => [
                ['2026-02-04', null, 'শব-ই-বরাত', 'Shab-e-Barat'],
                ['2026-03-17', null, 'শব-ই-কদর', 'Shab-e-Qadr'],
                ['2026-03-19', '2026-03-23', 'ঈদুল ফিতর', 'Eid-ul-Fitr'],
                ['2026-05-01', null, 'বুদ্ধ পূর্ণিমা', 'Buddha Purnima'],
                ['2026-05-26', '2026-05-30', 'ঈদুল আযহা', 'Eid-ul-Azha'],
                ['2026-06-26', null, 'আশুরা', 'Ashura'],
                ['2026-08-26', null, 'ঈদে মিলাদুন্নবী (সা.)', 'Eid-e-Miladunnabi'],
                ['2026-09-04', null, 'শুভ জন্মাষ্টমী', 'Janmashtami'],
                ['2026-10-20', '2026-10-21', 'দুর্গাপূজা (বিজয়া দশমী)', 'Durga Puja (Bijoya Dashami)'],
            ],
            2027 => [
                ['2027-01-24', null, 'শব-ই-বরাত', 'Shab-e-Barat'],
                ['2027-03-06', null, 'শব-ই-কদর', 'Shab-e-Qadr'],
                ['2027-03-09', '2027-03-13', 'ঈদুল ফিতর', 'Eid-ul-Fitr'],
                ['2027-05-16', '2027-05-20', 'ঈদুল আযহা', 'Eid-ul-Azha'],
                ['2027-05-20', null, 'বুদ্ধ পূর্ণিমা', 'Buddha Purnima'],
                ['2027-06-15', null, 'আশুরা', 'Ashura'],
                ['2027-08-15', null, 'ঈদে মিলাদুন্নবী (সা.)', 'Eid-e-Miladunnabi'],
                ['2027-08-25', null, 'শুভ জন্মাষ্টমী', 'Janmashtami'],
                ['2027-10-09', '2027-10-10', 'দুর্গাপূজা (বিজয়া দশমী)', 'Durga Puja (Bijoya Dashami)'],
            ],
        ];

        foreach ([2026, 2027] as $year) {
            foreach ($fixed as [$md, $end, $bn, $en]) {
                $this->put("$year-$md", null, $bn, $en, 'public', false);
            }
            foreach ($lunar[$year] as [$start, $end, $bn, $en]) {
                $this->put($start, $end, $bn, $en, 'public', true);
            }
            // Civil courts' winter vacation (lower judiciary). Confirm each year.
            $this->put("$year-12-17", "$year-12-31", 'দেওয়ানী আদালতের শীতকালীন অবকাশ', 'Civil courts winter vacation', 'vacation', true);
        }
    }

    protected function put(string $date, ?string $end, string $bn, string $en, string $type, bool $approx): void
    {
        if (Holiday::whereDate('date', $date)->where('title_en', $en)->exists()) {
            return;
        }
        Holiday::create(['date' => $date, 'end_date' => $end, 'title_bn' => $bn, 'title_en' => $en, 'type' => $type, 'is_approximate' => $approx]);
    }
}
