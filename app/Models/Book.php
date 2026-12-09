<?php

namespace App\Models;

use App\Enums\CopyStatus;
use App\Enums\GradeBand;
use Database\Factories\BookFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    /** @use HasFactory<BookFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'subtitle',
        'author',
        'isbn',
        'category_id',
        'grade_band',
        'publisher',
        'published_year',
        'cover_path',
        'synopsis',
        'is_featured',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'grade_band' => GradeBand::class,
            'is_featured' => 'boolean',
            'archived_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    public function scopeWithPublicCopyCounts(Builder $query): Builder
    {
        return $query->withCount([
            'copies as public_copies_count' => static fn (Builder $copies) => $copies
                ->where('status', '!=', CopyStatus::Withdrawn),
            'copies as available_copies_count' => static fn (Builder $copies) => $copies
                ->where('status', CopyStatus::Available),
        ]);
    }
}
