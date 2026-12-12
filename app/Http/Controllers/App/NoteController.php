<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\DailyNote;
use App\Models\LegalCase;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NoteController extends Controller
{
    public function index(Request $request)
    {
        $date = $request->query('date', today()->toDateString());
        $notes = DailyNote::with('user', 'legalCase')->whereDate('note_date', $date)->latest()->get();
        $recent = DailyNote::with('user', 'legalCase')->whereDate('note_date', '!=', $date)->latest('note_date')->limit(20)->get();

        return view('app.notes', compact('notes', 'recent', 'date'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'note_date' => ['required', 'date'],
            'body' => ['required', 'string', 'max:5000'],
            'legal_case_id' => ['nullable', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())],
        ]);
        DailyNote::create($data + ['user_id' => $request->user()->id]);

        return back()->with('success', __('Note saved.'));
    }

    public function destroy(DailyNote $note)
    {
        $note->delete();

        return back()->with('success', __('Deleted.'));
    }
}
