<?php

namespace App\Services;

use App\Models\Chamber;
use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DocumentService
{
    public const ALLOWED_MIMES = 'pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,txt';

    public const MAX_KB = 25600;

    public function disk()
    {
        return Storage::disk('local');
    }

    public function store(Chamber $chamber, UploadedFile $file, array $attributes, ?string $ocrText = null): Document
    {
        if (! $chamber->hasStorageFor($file->getSize())) {
            throw new RuntimeException(__('Storage quota exceeded. Please upgrade your package.'));
        }

        return DB::transaction(function () use ($chamber, $file, $attributes, $ocrText) {
            $document = Document::create([
                'chamber_id' => $chamber->id,
                'legal_case_id' => $attributes['legal_case_id'] ?? null,
                'client_id' => $attributes['client_id'] ?? null,
                'folder' => $attributes['folder'] ?? 'General',
                'title' => $attributes['title'] ?? pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'tags' => $attributes['tags'] ?? [],
                'shared_with_client' => (bool) ($attributes['shared_with_client'] ?? false),
                'uploaded_by' => auth()->id(),
                'current_version' => 0,
            ]);
            $this->addVersion($document, $chamber, $file, $attributes['note'] ?? null, $ocrText);

            return $document->fresh();
        });
    }

    public function addVersion(Document $document, Chamber $chamber, UploadedFile $file, ?string $note = null, ?string $ocrText = null): DocumentVersion
    {
        if (! $chamber->hasStorageFor($file->getSize())) {
            throw new RuntimeException(__('Storage quota exceeded. Please upgrade your package.'));
        }
        $version = $document->current_version + 1;
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $dir = "chambers/{$chamber->id}/documents/{$document->id}";
        $name = 'v'.$version.'-'.Str::random(16).'.'.$ext;
        $path = $file->storeAs($dir, $name, 'local');
        $mime = $file->getMimeType();

        $v = $document->versions()->create([
            'version' => $version,
            'path' => $path,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $mime,
            'size' => $file->getSize(),
            'note' => $note,
            'created_by' => auth()->id(),
        ]);
        $document->update(['current_version' => $version]);
        DB::table('chambers')->where('id', $chamber->id)->increment('storage_used', $file->getSize());
        $chamber->storage_used += $file->getSize();

        $text = trim((string) $ocrText);
        if ($text === '') {
            $text = $this->extractText($this->disk()->path($path), (string) $mime);
        }
        if ($text !== '') {
            $document->update(['ocr_text' => mb_substr($text, 0, 500000)]);
        }

        return $v;
    }

    /** Extract searchable text: PDF text layer, or server-side Tesseract when available. */
    public function extractText(string $fullPath, string $mime): string
    {
        try {
            if ($mime === 'application/pdf') {
                $text = (new \Smalot\PdfParser\Parser)->parseFile($fullPath)->getText();
                if (trim($text) !== '') {
                    return trim($text);
                }
            }
            if (str_starts_with($mime, 'image/') && $this->tesseractAvailable()) {
                $out = shell_exec('tesseract '.escapeshellarg($fullPath).' stdout -l ben+eng 2>/dev/null');

                return trim((string) $out);
            }
        } catch (Throwable) {
        }

        return '';
    }

    public function tesseractAvailable(): bool
    {
        if (! function_exists('shell_exec') || in_array('shell_exec', array_map('trim', explode(',', (string) ini_get('disable_functions'))), true)) {
            return false;
        }

        return (bool) trim((string) @shell_exec('command -v tesseract 2>/dev/null'));
    }

    public function delete(Document $document): void
    {
        $chamberId = $document->chamber_id;
        $bytes = 0;
        foreach ($document->versions as $v) {
            $bytes += $v->size;
            $this->disk()->delete($v->path);
        }
        $document->versions()->delete();
        $document->forceDelete();
        DB::table('chambers')->where('id', $chamberId)->update([
            'storage_used' => DB::raw('CASE WHEN storage_used > '.(int) $bytes.' THEN storage_used - '.(int) $bytes.' ELSE 0 END'),
        ]);
    }
}
