<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\DocumentVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function document(Request $request, DocumentVersion $version)
    {
        $document = Document::withoutGlobalScopes()->with('legalCase')->findOrFail($version->document_id);
        $user = Auth::guard('web')->user();
        $client = Auth::guard('client')->user();

        $allowed = ($user && $user->chamber_id === $document->chamber_id && $user->hasPerm('documents.view'))
            || ($client && $document->chamber_id === $client->chamber_id && $document->shared_with_client
                && ($document->client_id === $client->id || $document->legalCase?->client_id === $client->id));
        abort_unless($allowed, 403);
        abort_unless(Storage::disk('local')->exists($version->path), 404);

        $name = $version->original_name ?: ($document->title.'.'.pathinfo($version->path, PATHINFO_EXTENSION));
        $headers = ['Content-Type' => $version->mime ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=600'];

        return $request->boolean('download')
            ? Storage::disk('local')->download($version->path, $name, $headers)
            : Storage::disk('local')->response($version->path, $name, $headers);
    }
}
