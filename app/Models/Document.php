<?php

namespace App\Models;

use App\Models\Concerns\BelongsToChamber;
use App\Models\Concerns\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\URL;

class Document extends Model
{
    use BelongsToChamber, LogsActivity, SoftDeletes;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['tags' => 'array', 'shared_with_client' => 'boolean'];
    }

    public function versions()
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('version');
    }

    public function latestVersion()
    {
        return $this->hasOne(DocumentVersion::class)->latestOfMany('version');
    }

    public function legalCase()
    {
        return $this->belongsTo(LegalCase::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function signedUrl(?DocumentVersion $version = null, bool $download = false, int $minutes = 15): string
    {
        $version ??= $this->latestVersion;

        return URL::temporarySignedRoute('files.document', now()->addMinutes($minutes), array_filter([
            'version' => $version->id,
            'download' => $download ? 1 : null,
        ]));
    }

    public function activityLabel(): string
    {
        return __('Document').': '.$this->title;
    }
}
