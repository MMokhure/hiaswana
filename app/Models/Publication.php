<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Publication extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'description',
        'author',
        'year',
        'type',
        'file_url',
        'status',
    ];

    /** A file uploaded through the admin (kept on the public disk), not a web link or a file shipped with the site. */
    public function isUploadedFile(): bool
    {
        return $this->file_url && ! str_starts_with($this->file_url, 'http') && ! str_starts_with($this->file_url, '/');
    }

    /** Where the publication opens: a web link, a file shipped with the site ("/assets/..."), or an uploaded file. */
    public function link(): ?string
    {
        if (! $this->file_url) {
            return null;
        }
        if (str_starts_with($this->file_url, 'http')) {
            return $this->file_url;
        }

        return str_starts_with($this->file_url, '/') ? url($this->file_url) : \Illuminate\Support\Facades\Storage::url($this->file_url);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }
}
