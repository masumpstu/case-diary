<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class Bangla
{
    public const DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    public const MONTHS = ['জানুয়ারি', 'ফেব্রুয়ারি', 'মার্চ', 'এপ্রিল', 'মে', 'জুন', 'জুলাই', 'আগস্ট', 'সেপ্টেম্বর', 'অক্টোবর', 'নভেম্বর', 'ডিসেম্বর'];

    public const DAYS = ['রবিবার', 'সোমবার', 'মঙ্গলবার', 'বুধবার', 'বৃহস্পতিবার', 'শুক্রবার', 'শনিবার'];

    public const BN_MONTHS = ['বৈশাখ', 'জ্যৈষ্ঠ', 'আষাঢ়', 'শ্রাবণ', 'ভাদ্র', 'আশ্বিন', 'কার্তিক', 'অগ্রহায়ণ', 'পৌষ', 'মাঘ', 'ফাল্গুন', 'চৈত্র'];

    protected static ?string $numerals = null;

    public static function toBn(string|int|float|null $value): string
    {
        return str_replace(range(0, 9), self::DIGITS, (string) $value);
    }

    public static function toEn(?string $value): string
    {
        return str_replace(self::DIGITS, range(0, 9), (string) $value);
    }

    /** Current numeral preference: 'bn' or 'en'. */
    public static function numerals(): string
    {
        if (static::$numerals) {
            return static::$numerals;
        }
        $pref = request()?->cookie('numerals');
        if (! in_array($pref, ['bn', 'en'], true)) {
            $pref = Settings::get('theme.numerals', app()->getLocale() === 'bn' ? 'bn' : 'en');
        }

        return in_array($pref, ['bn', 'en'], true) ? $pref : 'bn';
    }

    public static function setNumerals(?string $value): void
    {
        static::$numerals = $value;
    }

    public static function num(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }

        return static::numerals() === 'bn' ? static::toBn($value) : (string) $value;
    }

    /** Bangladeshi (lakh/crore) grouping. */
    public static function group(float|int|string $amount, int $decimals = 0): string
    {
        $amount = round((float) $amount, $decimals);
        $negative = $amount < 0;
        $amount = abs($amount);
        $whole = (string) floor($amount);
        $fraction = $decimals > 0 ? '.'.str_pad((string) round(($amount - floor($amount)) * (10 ** $decimals)), $decimals, '0', STR_PAD_LEFT) : '';
        if (strlen($whole) > 3) {
            $last3 = substr($whole, -3);
            $rest = substr($whole, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $whole = $rest.','.$last3;
        }

        return ($negative ? '-' : '').$whole.$fraction;
    }

    public static function money(float|int|string|null $amount): string
    {
        return '৳ '.static::num(static::group($amount ?? 0));
    }

    public static function date(CarbonInterface|string|null $date, bool $withDay = false, ?bool $bangabda = null): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);
        if (app()->getLocale() !== 'bn') {
            $out = $date->format($withDay ? 'D, d M Y' : 'd M Y');

            return static::num($out);
        }
        $out = static::num($date->format('j')).' '.self::MONTHS[$date->month - 1].' '.static::num($date->format('Y'));
        if ($withDay) {
            $out = self::DAYS[$date->dayOfWeek].', '.$out;
        }
        $bangabda ??= (bool) Settings::get('theme.bangla_calendar', false);
        if ($bangabda) {
            $out .= ' ('.static::bangabda($date).')';
        }

        return $out;
    }

    public static function shortDate(CarbonInterface|string|null $date): string
    {
        if (! $date) {
            return '';
        }
        $date = $date instanceof CarbonInterface ? $date : Carbon::parse($date);

        return static::num($date->format('d/m/Y'));
    }

    /** Revised Bangla calendar (Bangladesh, 2019). */
    public static function bangabdaParts(CarbonInterface $date): array
    {
        $d = Carbon::create($date->year, $date->month, $date->day);
        $startYear = $d->greaterThanOrEqualTo(Carbon::create($d->year, 4, 14)) ? $d->year : $d->year - 1;
        $start = Carbon::create($startYear, 4, 14);
        $days = (int) $start->diffInDays($d);
        $leap = Carbon::create($startYear + 1, 1, 1)->isLeapYear();
        $lengths = [31, 31, 31, 31, 31, 31, 30, 30, 30, 30, $leap ? 30 : 29, 30];
        $month = 0;
        while ($month < 11 && $days >= $lengths[$month]) {
            $days -= $lengths[$month];
            $month++;
        }

        return ['day' => $days + 1, 'month' => $month, 'year' => $startYear - 593];
    }

    public static function bangabda(CarbonInterface $date): string
    {
        $p = static::bangabdaParts($date);

        return static::toBn($p['day']).' '.self::BN_MONTHS[$p['month']].' '.static::toBn($p['year']).' বঙ্গাব্দ';
    }

    /** Normalise Bangladeshi mobile numbers to 8801XXXXXXXXX. */
    public static function msisdn(?string $mobile): ?string
    {
        if (! $mobile) {
            return null;
        }
        $digits = preg_replace('/\D/', '', static::toEn($mobile));
        if (str_starts_with($digits, '880')) {
            $digits = substr($digits, 3);
        } elseif (str_starts_with($digits, '88')) {
            $digits = substr($digits, 2);
        }
        if (strlen($digits) === 10 && $digits[0] === '1') {
            $digits = '0'.$digits;
        }
        if (! preg_match('/^01[3-9]\d{8}$/', $digits)) {
            return null;
        }

        return '88'.$digits;
    }

    /** Local 01XXXXXXXXX format. */
    public static function localMobile(?string $mobile): ?string
    {
        $m = static::msisdn($mobile);

        return $m ? substr($m, 2) : $mobile;
    }
}
