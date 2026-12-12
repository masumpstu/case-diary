<?php

namespace App\Services;

use App\Models\Hearing;
use App\Models\LegalCase;
use App\Services\Messaging\MessageService;
use App\Support\Bangla;
use Illuminate\Support\Facades\DB;

class HearingService
{
    public function __construct(protected MessageService $messages)
    {
    }

    public function create(LegalCase $case, array $data, ?Hearing $previous = null): Hearing
    {
        return DB::transaction(function () use ($case, $data, $previous) {
            $hearing = $case->hearings()->create([
                'chamber_id' => $case->chamber_id,
                'hearing_date' => $data['hearing_date'],
                'hearing_time' => $data['hearing_time'] ?? null,
                'purpose' => $data['purpose'] ?? null,
                'status' => 'scheduled',
                'previous_hearing_id' => $previous?->id,
            ]);
            $case->refreshNextHearing();
            $case->logEvent('hearing', __('Hearing scheduled').': '.Bangla::date($hearing->hearing_date), $hearing->purpose, now()->toDateString());
            $this->messages->scheduleReminders($hearing);

            return $hearing;
        });
    }

    public function update(Hearing $hearing, array $data): Hearing
    {
        $dateChanged = isset($data['hearing_date']) && $hearing->hearing_date->toDateString() !== $data['hearing_date'];
        $hearing->update(collect($data)->only(['hearing_date', 'hearing_time', 'purpose'])->all());
        $hearing->legalCase->refreshNextHearing();
        if ($dateChanged && $hearing->status === 'scheduled') {
            $hearing->legalCase->logEvent('hearing', __('Hearing date changed').': '.Bangla::date($hearing->hearing_date));
        }
        $this->messages->scheduleReminders($hearing->fresh());

        return $hearing;
    }

    /**
     * Save the result of a hearing. When a next date is given the next hearing is created
     * automatically and its reminders are scheduled.
     */
    public function saveResult(Hearing $hearing, array $data): ?Hearing
    {
        return DB::transaction(function () use ($hearing, $data) {
            $case = $hearing->legalCase;
            $hearing->update([
                'result' => $data['result'],
                'status' => 'done',
                'updated_by' => auth()->id(),
                'result_at' => now(),
            ]);
            $this->messages->cancelReminders($hearing);
            $case->logEvent('result', __('Hearing result').': '.Bangla::date($hearing->hearing_date), $data['result'], $hearing->hearing_date);

            $next = null;
            if (! empty($data['next_date'])) {
                $next = $this->create($case, [
                    'hearing_date' => $data['next_date'],
                    'hearing_time' => $data['next_time'] ?? null,
                    'purpose' => $data['next_purpose'] ?? null,
                ], $hearing);
                $hearing->update(['next_hearing_id' => $next->id]);
            }

            if (! empty($data['case_status']) && $data['case_status'] !== $case->status) {
                $old = $case->statusLabel();
                $case->update(['status' => $data['case_status']]);
                $case->logEvent('status', __('Status changed').': '.$old.' → '.$case->statusLabel());
            }
            $case->refreshNextHearing();

            if (! empty($data['notify_client'])) {
                $this->messages->queueResult($hearing->fresh(), $next);
            }

            return $next;
        });
    }

    public function cancel(Hearing $hearing): void
    {
        $hearing->update(['status' => 'cancelled']);
        $this->messages->cancelReminders($hearing);
        $hearing->legalCase->refreshNextHearing();
    }

    public function delete(Hearing $hearing): void
    {
        $case = $hearing->legalCase;
        $this->messages->cancelReminders($hearing);
        $hearing->delete();
        $case->refreshNextHearing();
    }
}
