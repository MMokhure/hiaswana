<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A governance document. Files live on the private "local" disk and are served through a controller. */
class Document extends Model
{
    public const CATEGORIES = [
        'constitution' => 'Constitution & by-laws',
        'minutes'      => 'Meeting minutes',
        'financial'    => 'Financial statements',
        'report'       => 'Annual reports',
        'policy'       => 'Policies',
        'other'        => 'Other documents',
    ];

    public const VISIBILITY = [
        'public'   => 'Public: listed on the website',
        'internal' => 'Internal: admins only',
    ];

    protected $fillable = [
        'title', 'category', 'description', 'document_date', 'visibility', 'file_path',
        'original_name', 'mime_type', 'size', 'meeting_id', 'uploaded_by',
    ];

    protected $casts = ['document_date' => 'date'];

    protected static function booted(): void
    {
        static::deleted(fn (Document $d) => Storage::disk('local')->delete($d->file_path));
    }

    public function meeting(): BelongsTo
    {
        return $this->belongsTo(Meeting::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopePublic($q)
    {
        return $q->where('visibility', 'public');
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst($this->category);
    }

    public function sizeLabel(): string
    {
        $kb = $this->size / 1024;
        return $kb >= 1024 ? number_format($kb / 1024, 1) . ' MB' : max(1, (int) round($kb)) . ' KB';
    }

    public function icon(): string
    {
        return match (true) {
            str_contains((string) $this->mime_type, 'pdf')         => 'bi-file-earmark-pdf',
            str_contains((string) $this->mime_type, 'word')        => 'bi-file-earmark-word',
            str_contains((string) $this->mime_type, 'sheet'),
            str_contains((string) $this->mime_type, 'excel')       => 'bi-file-earmark-spreadsheet',
            str_contains((string) $this->mime_type, 'presentation') => 'bi-file-earmark-slides',
            default                                                 => 'bi-file-earmark-text',
        };
    }

    public function download()
    {
        $ext = pathinfo($this->original_name, PATHINFO_EXTENSION);
        $name = \Illuminate\Support\Str::slug($this->title) . ($ext ? '.' . $ext : '');

        return Storage::disk('local')->download($this->file_path, $name, [
            'Content-Type' => $this->mime_type ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
