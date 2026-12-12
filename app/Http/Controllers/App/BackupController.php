<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupController extends Controller
{
    public const TABLES = ['clients', 'legal_cases', 'case_events', 'hearings', 'daily_notes', 'tasks', 'documents', 'payments', 'expenses', 'drafts', 'draft_templates', 'message_logs', 'courts', 'lawyers', 'activity_logs'];

    public function download(Request $request)
    {
        $chamber = Tenant::get();
        $path = tempnam(sys_get_temp_dir(), 'bak');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('chamber.json', json_encode($chamber->makeHidden([])->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $zip->addFromString('users.json', json_encode(DB::table('users')->where('chamber_id', $chamber->id)->get(['id', 'name', 'email', 'phone', 'role', 'designation', 'is_active', 'created_at']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        foreach (self::TABLES as $table) {
            $rows = DB::table($table)->where('chamber_id', $chamber->id)->get();
            $zip->addFromString($table.'.json', json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        $docIds = DB::table('documents')->where('chamber_id', $chamber->id)->pluck('id');
        $versions = DB::table('document_versions')->whereIn('document_id', $docIds)->get();
        $zip->addFromString('document_versions.json', json_encode($versions, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        if ($request->boolean('files')) {
            foreach ($versions as $v) {
                if (Storage::disk('local')->exists($v->path)) {
                    $zip->addFile(Storage::disk('local')->path($v->path), 'files/'.$v->path);
                }
            }
        }
        $zip->close();

        return response()->download($path, 'case-diary-backup-'.now()->format('Y-m-d-His').'.zip')->deleteFileAfterSend();
    }
}
