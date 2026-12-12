<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Court;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourtController extends Controller
{
    public const CATEGORIES = ['supreme' => 'Supreme Court', 'district' => 'District / Sessions', 'magistrate' => 'Magistrate', 'metropolitan' => 'Metropolitan', 'tribunal' => 'Special Tribunal', 'custom' => 'Other'];

    public function index(Request $request)
    {
        $q = mb_strtolower(trim((string) $request->query('q')));
        $courts = Court::whereNull('chamber_id')
            ->when($q !== '', fn ($w) => $w->where('search_text', 'like', "%{$q}%"))
            ->when($request->filled('category'), fn ($w) => $w->where('category', $request->query('category')))
            ->orderBy('sort')->paginate(50)->withQueryString();

        return view('admin.courts', ['courts' => $courts, 'q' => $q, 'categories' => self::CATEGORIES, 'total' => Court::whereNull('chamber_id')->count()]);
    }

    protected function rules(): array
    {
        return [
            'name_bn' => ['required', 'string', 'max:200'],
            'name_en' => ['nullable', 'string', 'max:200'],
            'category' => ['required', Rule::in(array_keys(self::CATEGORIES))],
            'division' => ['nullable', 'string', 'max:60'],
            'district' => ['nullable', 'string', 'max:60'],
            'district_en' => ['nullable', 'string', 'max:60'],
        ];
    }

    public function store(Request $request)
    {
        Court::create($request->validate($this->rules()) + ['chamber_id' => null, 'sort' => 100000]);

        return back()->with('success', __('Court added.'));
    }

    public function update(Request $request, Court $court)
    {
        $court->update($request->validate($this->rules()));

        return back()->with('success', __('Saved.'));
    }

    public function destroy(Court $court)
    {
        $court->delete();

        return back()->with('success', __('Deleted.'));
    }
}
