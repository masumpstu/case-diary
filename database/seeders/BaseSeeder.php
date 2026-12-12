<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Support\Settings;
use Illuminate\Database\Seeder;

/** Data every installation needs: packages, courts, holidays, draft templates and default settings. */
class BaseSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['name' => 'ফ্রি ট্রায়াল', 'name_en' => 'Free trial', 'type' => 'trial', 'price' => 0, 'duration_days' => 14, 'max_cases' => 50, 'max_storage_mb' => 200, 'max_users' => 2, 'sms_credits' => 20, 'is_default_trial' => true, 'sort' => 1,
                'description' => 'সব ফিচার ১৪ দিন বিনামূল্যে ব্যবহার করুন।'],
            ['name' => 'মাসিক', 'name_en' => 'Monthly', 'type' => 'monthly', 'price' => 500, 'duration_days' => 30, 'max_cases' => 1000, 'max_storage_mb' => 2048, 'max_users' => 5, 'sms_credits' => 200, 'sort' => 2,
                'description' => 'একক আইনজীবী ও ছোট চেম্বারের জন্য।'],
            ['name' => 'বার্ষিক', 'name_en' => 'Yearly', 'type' => 'yearly', 'price' => 5000, 'duration_days' => 365, 'max_cases' => null, 'max_storage_mb' => 10240, 'max_users' => 15, 'sms_credits' => 3000, 'sort' => 3,
                'description' => 'সীমাহীন মামলা, বেশি স্টোরেজ ও এসএমএস। দুই মাস ফ্রি।'],
        ];
        foreach ($plans as $p) {
            Plan::firstOrCreate(['name_en' => $p['name_en']], $p);
        }

        $this->call([CourtSeeder::class, HolidaySeeder::class, DraftTemplateSeeder::class]);

        $defaults = [
            'default_locale' => 'bn',
            'portal_demo_otp' => false,
            'morning_summary_time' => '07:30',
            'sms_gateway' => ['provider' => 'custom', 'method' => 'GET', 'url' => ''],
            'whatsapp' => ['api_version' => 'v21.0', 'language' => 'bn', 'param_order' => 'client_name,case_no,court,date,purpose'],
        ];
        foreach ($defaults as $key => $value) {
            if (Settings::get($key) === null) {
                Settings::set($key, $value);
            }
        }
    }
}
