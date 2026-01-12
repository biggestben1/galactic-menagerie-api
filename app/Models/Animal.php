<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Animal extends Model
{
    /** @use HasFactory<\Database\Factories\AnimalFactory> */
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'species',
        'preferred_environment',
        'name',
        'enclosure_id',
    ];

    /**
     * Get the enclosure this animal is in.
     */
    public function enclosure(): BelongsTo
    {
        return $this->belongsTo(Enclosure::class);
    }

    /**
     * Check if the animal can survive in the given enclosure type.
     */
    public function canSurviveIn(string $enclosureType): bool
    {
        return $this->preferred_environment === $enclosureType;
    }
}
