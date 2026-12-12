<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class HolidayController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->query('year', now()->year);
        $holidays = Holiday::whereYear('date', $year)->orderBy('date')->get();

        return view('admin.holidays', compact('holidays', 'year'));
    }

    protected function rules(): array
    {
        return [
            'date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:date'],
            'title_bn' => ['required', 'string', 'max:150'],
            'title_en' => ['nullable', 'string', 'max:150'],
            'type' => ['required', Rule::in(['public', 'court', 'vacation'])],
        ];
    }

    public function store(Request $request)
    {
        Holiday::create($request->validate($this->rules()) + ['is_approximate' => $request->boolean('is_approximate')]);

        return back()->with('success', __('Holiday saved.'));
    }

    public function update(Request $request, Holiday $holiday)
    {
        $holiday->update($request->validate($this->rules()) + ['is_approximate' => $request->boolean('is_approximate')]);

        return back()->with('success', __('Holiday saved.'));
    }

    public function destroy(Holiday $holiday)
    {
        $holiday->delete();

        return back()->with('success', __('Deleted.'));
    }
}
