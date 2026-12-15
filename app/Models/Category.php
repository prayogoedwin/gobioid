<?php

namespace App\Models;

use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasUniqueSlug;

    protected $fillable = [
        'name',
        'slug',
    ];

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
