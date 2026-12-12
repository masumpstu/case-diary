<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Draft;
use App\Models\DraftTemplate;
use App\Models\LegalCase;
use App\Services\DraftRenderer;
use App\Services\PdfService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DraftController extends Controller
{
    public function index()
    {
        $drafts = Draft::with('legalCase', 'template')->latest()->paginate(25);
        $templates = DraftTemplate::orderBy('name')->get();

        return view('app.drafts.index', compact('drafts', 'templates'));
    }

    public function create(Request $request)
    {
        $templates = DraftTemplate::orderBy('name')->get();
        $case = $request->filled('case_id') ? LegalCase::find($request->integer('case_id')) : null;

        return view('app.drafts.create', compact('templates', 'case'));
    }

    public function store(Request $request, DraftRenderer $renderer)
    {
        $data = $request->validate([
            'draft_template_id' => ['required', Rule::exists('draft_templates', 'id')->where(fn ($q) => $q->whereNull('chamber_id')->orWhere('chamber_id', Tenant::id()))],
            'legal_case_id' => ['nullable', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())],
        ]);
        $template = DraftTemplate::findOrFail($data['draft_template_id']);
        $case = isset($data['legal_case_id']) ? LegalCase::with('client', 'court')->find($data['legal_case_id']) : null;
        $draft = Draft::create([
            'legal_case_id' => $case?->id,
            'draft_template_id' => $template->id,
            'created_by' => $request->user()->id,
            'title' => $template->name.($case ? ' — '.$case->case_no : ''),
            'body' => $renderer->render($template->body, $case, $request->user()),
        ]);

        return redirect()->route('drafts.edit', $draft);
    }

    public function edit(Draft $draft)
    {
        return view('app.drafts.edit', compact('draft'));
    }

    public function update(Request $request, Draft $draft, DraftRenderer $renderer)
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:200'], 'body' => ['required', 'string', 'max:200000']]);
        $draft->update(['title' => $data['title'], 'body' => $renderer->clean($data['body'])]);

        return back()->with('success', __('Draft saved.'));
    }

    public function print(Draft $draft)
    {
        return view('app.drafts.print', compact('draft'));
    }

    public function pdf(Draft $draft, PdfService $pdf)
    {
        return $pdf->view('app.drafts.print', compact('draft'), 'draft-'.$draft->id.'.pdf');
    }

    public function destroy(Draft $draft)
    {
        $draft->delete();

        return redirect()->route('drafts.index')->with('success', __('Deleted.'));
    }
}
