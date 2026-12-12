<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\DraftTemplate;
use App\Services\DraftRenderer;
use App\Support\Tenant;
use Illuminate\Http\Request;

class DraftTemplateController extends Controller
{
    public function index()
    {
        $templates = DraftTemplate::orderByRaw('chamber_id is null')->orderBy('name')->get();

        return view('app.drafts.templates', compact('templates'));
    }

    public function create(Request $request)
    {
        $template = new DraftTemplate(['category' => 'petition']);
        if ($request->filled('copy') && ($src = DraftTemplate::find($request->integer('copy')))) {
            $template->fill(['name' => $src->name.' (copy)', 'category' => $src->category, 'body' => $src->body]);
        }

        return view('app.drafts.template-form', ['template' => $template, 'placeholders' => DraftRenderer::PLACEHOLDERS]);
    }

    public function store(Request $request, DraftRenderer $renderer)
    {
        $data = $this->validated($request);
        DraftTemplate::create(['chamber_id' => Tenant::id(), 'name' => $data['name'], 'category' => $data['category'], 'body' => $renderer->clean($data['body'])]);

        return redirect()->route('draft-templates.index')->with('success', __('Template saved.'));
    }

    public function edit(DraftTemplate $template)
    {
        abort_unless($template->chamber_id === Tenant::id(), 403, __('System templates cannot be edited. Make a copy instead.'));

        return view('app.drafts.template-form', ['template' => $template, 'placeholders' => DraftRenderer::PLACEHOLDERS]);
    }

    public function update(Request $request, DraftTemplate $template, DraftRenderer $renderer)
    {
        abort_unless($template->chamber_id === Tenant::id(), 403);
        $data = $this->validated($request);
        $template->update(['name' => $data['name'], 'category' => $data['category'], 'body' => $renderer->clean($data['body'])]);

        return redirect()->route('draft-templates.index')->with('success', __('Template saved.'));
    }

    public function destroy(DraftTemplate $template)
    {
        abort_unless($template->chamber_id === Tenant::id(), 403);
        $template->delete();

        return back()->with('success', __('Deleted.'));
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', 'string', 'max:40'],
            'body' => ['required', 'string', 'max:200000'],
        ]);
    }
}
