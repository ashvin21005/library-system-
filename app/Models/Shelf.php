<?php

namespace App\Models;

use Database\Factories\ShelfFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shelf extends Model
{
    /** @use HasFactory<ShelfFactory> */
    use HasFactory;

    protected $fillable = ['code', 'name', 'description'];

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }
}
