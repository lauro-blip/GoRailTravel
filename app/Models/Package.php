<?php

namespace App\Models;

use App\Models\Concerns\HasUrlPaths;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    use HasUrlPaths;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'route' => 'array',
            'price' => 'decimal:2',
            'original_price' => 'decimal:2',
            'discount_verified_at' => 'datetime',
            'counts_verified_at' => 'datetime',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'is_trending' => 'boolean',
            'is_special_offer' => 'boolean',
        ];
    }

    public function countries(): BelongsToMany
    {
        return $this->belongsToMany(Country::class);
    }

    public function cities(): BelongsToMany
    {
        return $this->belongsToMany(City::class);
    }

    public function regions(): BelongsToMany
    {
        return $this->belongsToMany(Region::class);
    }

    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(Term::class);
    }

    public function itineraryDays(): HasMany
    {
        return $this->hasMany(ItineraryDay::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /** Strike-through price, only once the discount has been verified. */
    public function verifiedOriginalPrice(): ?string
    {
        return $this->discount_verified_at && $this->original_price > $this->price ? $this->original_price : null;
    }

    public function verifiedReviewCount(): ?int
    {
        return $this->counts_verified_at ? $this->review_count : null;
    }

    public function verifiedBookedCount(): ?int
    {
        return $this->counts_verified_at ? $this->booked_count : null;
    }
}
