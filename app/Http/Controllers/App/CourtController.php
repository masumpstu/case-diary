<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Court;
use App\Models\CourtUsage;
use App\Support\Bangla;
use App\Support\Tenant;
use Illuminate\Http\Request;

class CourtController extends Controller
{
    /** Autocomplete: most used first, then Bangla/English partial match. */
    public function search(Request $request)
    {
        $q = mb_strtolower(trim((string) $request->query('q')));
        $district = $request->query('district');
        $division = $request->query('division');
        $usage = CourtUsage::query()->pluck('uses', 'court_id');

        $query = Court::query();
        if ($district && $request->boolean('strict')) {
            $query->where(fn ($w) => $w->where('district', $district)->orWhere('district_en', $district));
        } elseif ($district) {
            $query->where(fn ($w) => $w->where('district', $district)->orWhere('district_en', $district)->orWhereNull('district'));
        } elseif ($division) {
            $query->where(fn ($w) => $w->where('division', $division)->orWhere('division_en', $division)->orWhereNull('division'));
        }
        if ($q !== '') {
            foreach (preg_split('/\s+/u', $q) as $word) {
                $query->where('search_text', 'like', '%'.$word.'%');
            }
        } else {
            if ($usage->isEmpty() && ! $district && ! $division) {
                $query->whereIn('category', ['supreme', 'custom'])->orWhereNotNull('chamber_id');
            } elseif (! $district && ! $division) {
                $query->whereIn('id', $usage->keys());
            }
        }

        $courts = $query->limit(400)->get()
            ->sortBy([fn ($a, $b) => ($usage[$b->id] ?? 0) <=> ($usage[$a->id] ?? 0), fn ($a, $b) => $a->sort <=> $b->sort])
            ->take($district ? 150 : 30)
            ->values();

        return response()->json($courts->map(fn (Court $c) => [
            'id' => $c->id,
            'label' => $c->label(),
            'district' => $c->district,
            'category' => $c->category,
            'used' => (int) ($usage[$c->id] ?? 0),
            'custom' => $c->chamber_id !== null,
        ]));
    }

    public function districts()
    {
        $rows = Court::query()->whereNotNull('division')->select('division', 'division_en', 'district', 'district_en')->distinct()->orderBy('division')->orderBy('district')->get();
        $tree = [];
        foreach ($rows as $r) {
            $div = app()->getLocale() === 'en' && $r->division_en ? $r->division_en : $r->division;
            $dist = app()->getLocale() === 'en' && $r->district_en ? $r->district_en : $r->district;
            if (! $r->district) {
                $tree[$r->division] ??= ['label' => $div, 'districts' => []];

                continue;
            }
            $tree[$r->division] ??= ['label' => $div, 'districts' => []];
            $tree[$r->division]['districts'][$r->district] = $dist;
        }

        return response()->json($tree);
    }

    public function index(Request $request)
    {
        $courts = Court::whereNotNull('chamber_id')->orderBy('name_bn')->get();
        $usage = CourtUsage::with('court')->orderByDesc('uses')->limit(15)->get();

        return view('app.courts', compact('courts', 'usage'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name_bn' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'district' => ['nullable', 'string', 'max:100'],
        ]);
        $court = Court::create($data + ['chamber_id' => Tenant::id(), 'category' => 'custom', 'sort' => 0]);
        if ($request->expectsJson()) {
            return response()->json(['id' => $court->id, 'label' => $court->label()]);
        }

        return back()->with('success', __('Court added.'));
    }

    public function destroy(Court $court)
    {
        abort_unless($court->chamber_id === Tenant::id(), 403);
        $court->delete();

        return back()->with('success', __('Deleted.'));
    }
}
