<?php

namespace App\Services\Messaging;

use App\Models\Chamber;
use App\Models\Client;
use App\Models\Hearing;
use App\Models\MessageLog;
use App\Support\Bangla;
use App\Support\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MessageService
{
    public const DEFAULT_TEMPLATES = [
        'reminder_before' => 'প্রিয় {client_name}, আপনার মামলা নং {case_no} ({court}) এর পরবর্তী শুনানি {date} তারিখে। উদ্দেশ্য: {purpose}। - {chamber}',
        'reminder_day' => 'প্রিয় {client_name}, আগামীকাল {date} আপনার মামলা নং {case_no} এর শুনানি, {court}। অনুগ্রহ করে সময়মতো উপস্থিত থাকুন। - {chamber}',
        'result' => 'প্রিয় {client_name}, মামলা নং {case_no} ({court}) এর {date} তারিখের ফলাফল: {result}। পরবর্তী তারিখ: {next_date}। - {chamber}',
    ];

    public const PLACEHOLDERS = ['{client_name}', '{case_no}', '{court}', '{date}', '{purpose}', '{result}', '{next_date}', '{chamber}', '{chamber_phone}'];

    public static function template(Chamber $chamber, string $type): string
    {
        $custom = $chamber->setting('templates.'.$type);

        return $custom ?: (self::DEFAULT_TEMPLATES[$type] ?? '');
    }

    public static function vars(Hearing $hearing, ?Hearing $next = null): array
    {
        $case = $hearing->legalCase;
        $chamber = $case->chamber ?? Tenant::get();

        return [
            'client_name' => (string) $case->client?->name,
            'case_no' => (string) $case->case_no,
            'court' => $case->courtLabel(),
            'date' => Bangla::date($hearing->hearing_date, false, false),
            'purpose' => (string) ($hearing->purpose ?: '-'),
            'result' => (string) ($hearing->result ?: '-'),
            'next_date' => $next ? Bangla::date($next->hearing_date, false, false) : '-',
            'chamber' => (string) $chamber?->name,
            'chamber_phone' => (string) $chamber?->phone,
        ];
    }

    public static function render(string $template, array $vars): string
    {
        $map = [];
        foreach ($vars as $k => $v) {
            $map['{'.$k.'}'] = $v;
        }

        return trim(strtr($template, $map));
    }

    /** Create scheduled reminder logs for a hearing (SMS / WhatsApp). */
    public function scheduleReminders(Hearing $hearing): int
    {
        $hearing->loadMissing('legalCase.client', 'legalCase.chamber', 'legalCase.court');
        $case = $hearing->legalCase;
        $client = $case?->client;
        $chamber = $case?->chamber;
        if (! $client || ! $chamber || $hearing->status !== 'scheduled') {
            return 0;
        }
        $this->cancelReminders($hearing);

        $date = $hearing->hearing_date->copy()->startOfDay();
        if ($date->lte(today())) {
            return 0;
        }
        [$hh, $mm] = array_map('intval', explode(':', (string) $chamber->setting('reminder_send_time', '09:00')) + [0, 0]);
        $daysBefore = (int) $chamber->setting('reminder_days_before', 3);
        $plan = [];
        if ($daysBefore > 1) {
            $at = $date->copy()->subDays($daysBefore)->setTime($hh, $mm);
            if ($date->gt(today()->addDay())) {
                $plan['reminder_before'] = $at->lt(now()) ? now() : $at;
            }
        }
        if ($chamber->setting('reminder_one_day', true)) {
            $at = $date->copy()->subDay()->setTime($hh, $mm);
            $plan['reminder_day'] = $at->lt(now()) ? now() : $at;
        }

        $channels = [];
        if ($chamber->setting('sms_reminders', true) && $client->sms_enabled && Bangla::msisdn($client->mobile)) {
            $channels['sms'] = $client->mobile;
        }
        if ($chamber->setting('whatsapp_reminders', false) && $client->whatsapp_enabled && Bangla::msisdn($client->whatsappNumber())) {
            $channels['whatsapp'] = $client->whatsappNumber();
        }

        $vars = static::vars($hearing);
        $count = 0;
        foreach ($plan as $type => $at) {
            $text = static::render(static::template($chamber, $type), $vars);
            foreach ($channels as $channel => $to) {
                MessageLog::create([
                    'chamber_id' => $chamber->id,
                    'client_id' => $client->id,
                    'legal_case_id' => $case->id,
                    'hearing_id' => $hearing->id,
                    'channel' => $channel,
                    'type' => $type,
                    'to' => Bangla::localMobile($to),
                    'message' => $text,
                    'status' => 'scheduled',
                    'segments' => SmsGateway::segments($text),
                    'scheduled_at' => $at,
                ]);
                $count++;
            }
        }

        return $count;
    }

    public function cancelReminders(Hearing $hearing): void
    {
        MessageLog::withoutGlobalScopes()
            ->where('hearing_id', $hearing->id)
            ->whereIn('type', ['reminder_before', 'reminder_day'])
            ->where('status', 'scheduled')
            ->update(['status' => 'cancelled']);
    }

    /** Queue a result message after a hearing update. */
    public function queueResult(Hearing $hearing, ?Hearing $next): array
    {
        $hearing->loadMissing('legalCase.client', 'legalCase.chamber', 'legalCase.court');
        $case = $hearing->legalCase;
        $client = $case->client;
        $chamber = $case->chamber;
        if (! $client || ! $chamber->setting('result_message', true)) {
            return [];
        }
        $text = static::render(static::template($chamber, 'result'), static::vars($hearing, $next));
        $logs = [];
        if ($chamber->setting('sms_reminders', true) && $client->sms_enabled && Bangla::msisdn($client->mobile)) {
            $logs[] = $this->queue($chamber, $client, 'sms', 'result', $text, $case->id, $hearing->id);
        }
        if ($chamber->setting('whatsapp_reminders', false) && $client->whatsapp_enabled && Bangla::msisdn($client->whatsappNumber())) {
            $logs[] = $this->queue($chamber, $client, 'whatsapp', 'result', $text, $case->id, $hearing->id);
        }

        return $logs;
    }

    public function queue(Chamber $chamber, ?Client $client, string $channel, string $type, string $text, ?int $caseId = null, ?int $hearingId = null, ?string $to = null): MessageLog
    {
        $to ??= $channel === 'whatsapp' ? $client?->whatsappNumber() : $client?->mobile;
        $log = MessageLog::create([
            'chamber_id' => $chamber->id,
            'client_id' => $client?->id,
            'legal_case_id' => $caseId,
            'hearing_id' => $hearingId,
            'user_id' => auth()->id(),
            'channel' => $channel,
            'type' => $type,
            'to' => Bangla::localMobile($to) ?? (string) $to,
            'message' => $text,
            'status' => 'pending',
            'segments' => SmsGateway::segments($text),
            'scheduled_at' => now(),
        ]);
        \App\Jobs\DeliverMessage::dispatch($log->id);

        return $log;
    }

    /** Actually send one message log. */
    public function deliver(MessageLog $log): MessageLog
    {
        if (! in_array($log->status, ['scheduled', 'pending'], true)) {
            return $log;
        }
        $chamber = Chamber::find($log->chamber_id);
        if ($log->hearing_id && in_array($log->type, ['reminder_before', 'reminder_day'], true)) {
            $hearing = Hearing::withoutGlobalScopes()->find($log->hearing_id);
            if (! $hearing || $hearing->status !== 'scheduled') {
                $log->update(['status' => 'cancelled', 'error' => 'Hearing no longer scheduled']);

                return $log;
            }
        }
        if ($chamber && ! $chamber->isUsable()) {
            $log->update(['status' => 'failed', 'error' => 'Subscription inactive']);

            return $log;
        }

        if ($log->channel === 'whatsapp') {
            $vars = [];
            if ($log->hearing_id && ($h = Hearing::withoutGlobalScopes()->with('legalCase.client', 'legalCase.court', 'legalCase.chamber')->find($log->hearing_id))) {
                $vars = static::vars($h, $h->nextHearing);
            }
            $result = WhatsAppCloud::forChamber($chamber)->send($log->to, $log->message, $log->type, $vars);
        } else {
            $gateway = SmsGateway::forChamber($chamber);
            if ($chamber && $gateway->usesSystemGateway && $chamber->sms_balance < $log->segments) {
                $log->update(['status' => 'failed', 'error' => 'Insufficient SMS balance']);

                return $log;
            }
            $result = $gateway->send($log->to, $log->message);
            if ($result['ok'] && $chamber && $gateway->usesSystemGateway) {
                DB::table('chambers')->where('id', $chamber->id)->decrement('sms_balance', $log->segments);
            }
        }

        $log->update([
            'status' => $result['ok'] ? 'sent' : 'failed',
            'sent_at' => $result['ok'] ? now() : null,
            'provider_message_id' => $result['id'],
            'provider_response' => $result['response'],
            'error' => $result['error'],
        ]);

        return $log;
    }

    /** Send all due scheduled/pending messages. */
    public function sendDue(int $limit = 200): int
    {
        $logs = MessageLog::withoutGlobalScopes()
            ->whereIn('status', ['scheduled', 'pending'])
            ->where('scheduled_at', '<=', now())
            ->where(fn ($q) => $q->where('status', 'scheduled')->orWhere('scheduled_at', '<=', now()->subMinutes(2)))
            ->orderBy('scheduled_at')
            ->limit($limit)
            ->get();
        foreach ($logs as $log) {
            $this->deliver($log);
        }

        return $logs->count();
    }

    /** One-time password SMS for the client portal (not charged to the chamber). */
    public function sendOtp(string $mobile, string $code, ?Chamber $chamber = null): array
    {
        $text = "Case Diary OTP: {$code}. ".__('Valid for 5 minutes.');
        $gateway = SmsGateway::forChamber($chamber);
        $result = $gateway->send($mobile, $text);
        MessageLog::create([
            'chamber_id' => $chamber?->id,
            'channel' => 'sms',
            'type' => 'otp',
            'to' => Bangla::localMobile($mobile),
            'message' => preg_replace('/\d{6}/', '******', $text),
            'status' => $result['ok'] ? 'sent' : 'failed',
            'sent_at' => $result['ok'] ? now() : null,
            'error' => $result['error'],
        ]);

        return $result;
    }

    public static function waLink(?string $number, string $text): ?string
    {
        $m = Bangla::msisdn($number);

        return $m ? 'https://wa.me/'.$m.'?text='.rawurlencode($text) : null;
    }
}
