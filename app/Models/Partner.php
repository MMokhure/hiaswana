<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;

/** An organisation HIASWANA has an agreement with, such as a signed MOU. */
class Partner extends Model
{
    protected $fillable = ['name', 'headline', 'description', 'announced_on', 'link_url', 'image', 'status'];

    protected $casts = ['announced_on' => 'date'];

    /** Published partners, newest agreement first. Empty if the table is not there yet. */
    public static function forHome(): Collection
    {
        try {
            return self::where('status', 'published')->orderByDesc('announced_on')->orderBy('name')->get();
        } catch (QueryException $e) {
            return collect();
        }
    }
}
