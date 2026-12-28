<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\Storage;

class TeamMember extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'role',
        'bio',
        'photo',
        'sort_order',
        'is_active',
    ];

    /** Place in the hierarchy on the team page, read from the role: 1 President, 2 Vice President, 3 everyone else. */
    public function tier(): int
    {
        $role = trim((string) $this->role);

        return match (true) {
            (bool) preg_match('/^(vice|deputy)[\s-]*(president|chair)/i', $role)           => 2,
            (bool) preg_match('/^(president(?![\s-]*elect)|chair(person|man|woman)?\b)/i', $role) => 1,
            default                                                                       => 3,
        };
    }

    public function getPhotoUrlAttribute(): string
    {
        return $this->photo
            ? Storage::url($this->photo)
            : asset('assets/img/team-default.webp');
    }
}
