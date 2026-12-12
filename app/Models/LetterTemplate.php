<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LetterTemplate extends Model
{
    protected $fillable = ['name', 'description', 'subject', 'body', 'for_members', 'is_active', 'sort_order'];

    protected $casts = ['for_members' => 'boolean', 'is_active' => 'boolean'];

    public function letters()
    {
        return $this->hasMany(Letter::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }
}
