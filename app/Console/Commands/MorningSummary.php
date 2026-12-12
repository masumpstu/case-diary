<?php

namespace App\Console\Commands;

use App\Models\Chamber;
use App\Models\Hearing;
use App\Notifications\HearingDigest;
use App\Support\Tenant;
use Illuminate\Console\Command;

class MorningSummary extends Command
{
    protected $signature = 'hearings:morning-summary';

    protected $description = "Notify lawyers and juniors about today's and tomorrow's hearings";

    public function handle(): int
    {
        $sent = 0;
        foreach (Chamber::where('status', '!=', 'suspended')->get() as $chamber) {
            if (! $chamber->isUsable()) {
                continue;
            }
            Tenant::run($chamber, function () use ($chamber, &$sent) {
                $today = Hearing::scheduled()->whereDate('hearing_date', today())->with('legalCase')->get();
                $tomorrow = Hearing::scheduled()->whereDate('hearing_date', today()->addDay())->count();
                $pending = Hearing::updatePending()->count();
                if ($today->isEmpty() && ! $tomorrow && ! $pending) {
                    return;
                }
                $lines = $today->take(10)->map(fn ($h) => $h->legalCase?->case_no.' - '.$h->legalCase?->courtLabel())->all();
                foreach ($chamber->users()->where('is_active', true)->whereIn('role', ['owner', 'junior', 'clerk'])->get() as $user) {
                    $user->notify(new HearingDigest($today->count(), $tomorrow, $pending, $lines));
                    $sent++;
                }
            });
        }
        $this->info("Sent {$sent} summaries.");

        return self::SUCCESS;
    }
}
