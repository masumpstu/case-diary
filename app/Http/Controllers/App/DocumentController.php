<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\LegalCase;
use App\Services\DocumentService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class DocumentController extends Controller
{
    public function __construct(protected DocumentService $service)
    {
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $documents = Document::with('legalCase', 'latestVersion')
            ->when($request->filled('case_id'), fn ($w) => $w->where('legal_case_id', $request->integer('case_id')))
            ->when($request->filled('folder'), fn ($w) => $w->where('folder', $request->query('folder')))
            ->when($request->filled('tag'), fn ($w) => $w->where('tags', 'like', '%"'.str_replace('"', '', $request->query('tag')).'"%'))
            ->when($q !== '', fn ($w) => $w->where(fn ($s) => $s->where('title', 'like', "%{$q}%")
                ->orWhere('ocr_text', 'like', "%{$q}%")
                ->orWhere('tags', 'like', "%{$q}%")
                ->orWhereHas('legalCase', fn ($c) => $c->where('case_no', 'like', "%{$q}%"))))
            ->latest()->paginate(24)->withQueryString();
        $folders = Document::query()->select('folder')->distinct()->orderBy('folder')->pluck('folder');
        $case = $request->filled('case_id') ? LegalCase::find($request->integer('case_id')) : null;
        $chamber = Tenant::get()->load('plan');

        return view('app.documents.index', compact('documents', 'folders', 'q', 'case', 'chamber'));
    }

    public function scan(Request $request)
    {
        $case = $request->filled('case_id') ? LegalCase::find($request->integer('case_id')) : null;
        $folders = Document::query()->select('folder')->distinct()->orderBy('folder')->pluck('folder');

        return view('app.documents.scan', compact('case', 'folders'));
    }

    protected function metaRules(): array
    {
        return [
            'title' => ['nullable', 'string', 'max:200'],
            'legal_case_id' => ['nullable', Rule::exists('legal_cases', 'id')->where('chamber_id', Tenant::id())],
            'client_id' => ['nullable', Rule::exists('clients', 'id')->where('chamber_id', Tenant::id())],
            'folder' => ['nullable', 'string', 'max:100'],
            'tags' => ['nullable', 'string', 'max:300'],
            'shared_with_client' => ['nullable', 'boolean'],
            'ocr_text' => ['nullable', 'string', 'max:500000'],
            'note' => ['nullable', 'string', 'max:200'],
        ];
    }

    protected function meta(Request $request, array $data): array
    {
        $tags = array_values(array_filter(array_map('trim', explode(',', (string) ($data['tags'] ?? '')))));
        $clientId = $data['client_id'] ?? null;
        if (! $clientId && ! empty($data['legal_case_id'])) {
            $clientId = LegalCase::find($data['legal_case_id'])?->client_id;
        }

        return [
            'title' => $data['title'] ?? null,
            'legal_case_id' => $data['legal_case_id'] ?? null,
            'client_id' => $clientId,
            'folder' => ($data['folder'] ?? '') ?: 'General',
            'tags' => $tags,
            'shared_with_client' => $request->boolean('shared_with_client'),
            'note' => $data['note'] ?? null,
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->metaRules() + [
            'files' => ['required', 'array', 'max:20'],
            'files.*' => ['file', 'mimes:'.DocumentService::ALLOWED_MIMES, 'max:'.DocumentService::MAX_KB],
        ]);
        $chamber = Tenant::get();
        $created = [];
        try {
            foreach ($request->file('files') as $i => $file) {
                $meta = $this->meta($request, $data);
                if (count($request->file('files')) > 1 && $meta['title']) {
                    $meta['title'] .= ' ('.($i + 1).')';
                }
                $created[] = $this->service->store($chamber, $file, $meta, $data['ocr_text'] ?? null);
            }
        } catch (RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->with('error', $e->getMessage());
        }
        foreach ($created as $doc) {
            if ($doc->legal_case_id) {
                $doc->legalCase->logEvent('document', __('Document added').': '.$doc->title);
            }
        }
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'url' => route('documents.show', $created[0])]);
        }

        return redirect(count($created) === 1 ? route('documents.show', $created[0]) : route('documents.index'))->with('success', __('Document uploaded.'));
    }

    public function show(Document $document)
    {
        $document->load('versions.creator', 'legalCase', 'client', 'uploader');
        $folders = Document::query()->select('folder')->distinct()->orderBy('folder')->pluck('folder');

        return view('app.documents.show', compact('document', 'folders'));
    }

    public function update(Request $request, Document $document)
    {
        $data = $request->validate($this->metaRules());
        $meta = $this->meta($request, $data);
        unset($meta['note']);
        $meta['title'] = $meta['title'] ?: $document->title;
        if ($request->has('ocr_text')) {
            $meta['ocr_text'] = $data['ocr_text'];
        }
        $document->update($meta);

        return back()->with('success', __('Document updated.'));
    }

    public function addVersion(Request $request, Document $document)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:'.DocumentService::ALLOWED_MIMES, 'max:'.DocumentService::MAX_KB],
            'note' => ['nullable', 'string', 'max:200'],
            'ocr_text' => ['nullable', 'string', 'max:500000'],
        ]);
        try {
            $this->service->addVersion($document, Tenant::get(), $request->file('file'), $request->input('note'), $request->input('ocr_text'));
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', __('New version uploaded.'));
    }

    public function destroy(Document $document)
    {
        $this->service->delete($document);

        return redirect()->route('documents.index')->with('success', __('Document deleted.'));
    }
}
