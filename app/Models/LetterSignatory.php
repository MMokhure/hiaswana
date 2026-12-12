<?php

namespace App\Models;

use App\Support\SignatureImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A person who signs HIASWANA letters, with their uploaded signature. */
class LetterSignatory extends Model
{
    protected $fillable = ['name', 'title', 'signature_path', 'is_default', 'updated_by'];

    protected $casts = ['is_default' => 'boolean'];

    protected static function booted(): void
    {
        static::deleted(fn (LetterSignatory $s) => $s->signature_path && Storage::disk('local')->delete($s->signature_path));
    }

    public function letters() { return $this->hasMany(Letter::class); }

    public static function default(): ?self
    {
        return static::where('is_default', true)->first();
    }

    public function makeDefault(): void
    {
        static::where('id', '!=', $this->id)->update(['is_default' => false]);
        $this->forceFill(['is_default' => true])->save();
    }

    public function hasSignature(): bool
    {
        return $this->signature_path && Storage::disk('local')->exists($this->signature_path);
    }

    public function signatureDataUri(): ?string
    {
        return SignatureImage::dataUri($this->signature_path);
    }

    public function replaceSignature(string $png): void
    {
        $old = $this->signature_path;
        $this->signature_path = SignatureImage::store($png, 'signatures/people');
        $this->save();
        if ($old) {
            Storage::disk('local')->delete($old);
        }
    }

    public function label(): string
    {
        return $this->name . ($this->title ? ' · ' . $this->title : '');
    }
}
