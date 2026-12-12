<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Hearing;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class CalendarController extends Controller
{
    public const COLORS = [
        'upcoming' => '#2563eb',
        'today' => '#d97706',
        'pending' => '#dc2626',
        'done' => '#16a34a',
        'cancelled' => '#9ca3af',
    ];

    public function index()
    {
        return view('app.calendar', ['colors' => self::COLORS]);
    }

    public function events(Request $request)
    {
        $start = Carbon::parse($request->query('start', today()->startOfMonth()))->startOfDay();
        $end = Carbon::parse($request->query('end', today()->endOfMonth()))->endOfDay();
        if ($start->diffInDays($end) > 120) {
            $end = $start->copy()->addDays(120);
        }

        $events = Hearing::with('legalCase.client')
            ->whereBetween('hearing_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->map(function (Hearing $h) {
                $status = $h->colorStatus();
                $date = $h->hearing_date->toDateString();

                return [
                    'id' => $h->id,
                    'title' => $h->legalCase?->case_no.($h->legalCase?->client ? ' · '.$h->legalCase->client->name : ''),
                    'start' => $h->hearing_time ? $date.'T'.$h->hearing_time : $date,
                    'allDay' => ! $h->hearing_time,
                    'color' => self::COLORS[$status],
                    'url' => route('cases.show', $h->legal_case_id),
                    'extendedProps' => ['status' => $status, 'purpose' => $h->purpose, 'court' => $h->legalCase?->courtLabel()],
                ];
            });

        $holidays = Holiday::where(fn ($q) => $q->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->orWhere(fn ($q) => $q->where('date', '<', $start->toDateString())->where('end_date', '>=', $start->toDateString())))
            ->get()
            ->flatMap(fn (Holiday $h) => [
                [
                    'title' => $h->title(),
                    'start' => $h->date->toDateString(),
                    'end' => ($h->end_date ?? $h->date)->copy()->addDay()->toDateString(),
                    'display' => 'background',
                    'color' => $h->type === 'vacation' ? '#fde68a' : '#fecaca',
                    'extendedProps' => ['holiday' => true, 'type' => $h->type],
                ],
                [
                    'title' => '★ '.$h->title(),
                    'start' => $h->date->toDateString(),
                    'end' => ($h->end_date ?? $h->date)->copy()->addDay()->toDateString(),
                    'allDay' => true,
                    'color' => $h->type === 'vacation' ? '#b45309' : '#be123c',
                    'classNames' => ['holiday-label'],
                    'extendedProps' => ['holiday' => true, 'type' => $h->type],
                ],
            ]);

        return response()->json($events->concat($holidays)->values());
    }
}
