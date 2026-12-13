<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    use HasFactory;          // Laravel wrote this line - keep it

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'publisher',
        'synopsis',
        'read_url',
        'year',
        'cover',
        'cover_credit',
        'category_id',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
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

    public function getYearLabelAttribute(): string
    {
        if ($this->year === null) {
            return 'Year not specified';
        }
        if ($this->year < 0) {
            return 'c. '.abs((int) $this->year).' BC';
        }
        if ($this->year > 0 && $this->year < 1000) {
            return 'c. '.$this->year.' AD';
        }

        return (string) $this->year;
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function availableCopiesCount(): int
    {
        return $this->copies->where('status', 'available')->count();
    }

    public function expectedReturnDate(): ?string
    {
        $loan = $this->copies()
            ->whereHas('loans', fn ($query) => $query->where('status', 'active'))
            ->with(['loans' => fn ($query) => $query->where('status', 'active')->orderBy('due_at')])
            ->get()
            ->pluck('loans')
            ->flatten()
            ->sortBy('due_at')
            ->first();

        return $loan?->due_at?->format('M j, Y');
    }

    public function availabilityStatus(): string
    {
        if ($this->copies->where('status', 'available')->isNotEmpty()) {
            return 'Available';
        }
        if ($this->copies->where('status', 'reserved')->isNotEmpty()) {
            return 'Reserved';
        }
        if ($this->copies->where('status', 'borrowed')->isNotEmpty()) {
            return 'Borrowed';
        }

        return 'Unavailable';
    }
}
