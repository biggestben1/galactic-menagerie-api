<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enclosure extends Model
{
    /** @use HasFactory<\Database\Factories\EnclosureFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'type',
        'capacity',
    ];

    /**
     * Get the animals in this enclosure.
     */
    public function animals(): HasMany
    {
        return $this->hasMany(Animal::class);
    }

    /**
     * Check if the enclosure is at capacity.
     */
    public function isAtCapacity(): bool
    {
        return $this->animals()->count() >= $this->capacity;
    }

    /**
     * Get the current occupancy count.
     */
    public function getOccupancyCount(): int
    {
        return $this->animals()->count();
    }
}
