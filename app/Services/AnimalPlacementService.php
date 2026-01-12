<?php

namespace App\Services;

use App\Models\Animal;
use App\Models\Enclosure;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\DB;

class AnimalPlacementService
{
    /**
     * Assign an animal to an enclosure, validating all business rules.
     *
     * @throws HttpResponseException if business rules are violated
     */
    public function assignAnimalToEnclosure(Animal $animal, Enclosure $enclosure): void
    {
        $this->validateSurvivalRule($animal, $enclosure);
        $this->validateCapacityRule($enclosure);

        $animal->enclosure_id = $enclosure->id;
        $animal->save();
    }

    /**
     * Transfer an animal from one enclosure to another, validating all business rules.
     *
     * @throws HttpResponseException if business rules are violated
     */
    public function transferAnimal(Animal $animal, Enclosure $targetEnclosure): void
    {
        $this->validateSurvivalRule($animal, $targetEnclosure);
        $this->validateCapacityRule($targetEnclosure);

        DB::transaction(function () use ($animal, $targetEnclosure): void {
            $animal->enclosure_id = $targetEnclosure->id;
            $animal->save();
        });
    }

    /**
     * Validate that an animal can survive in the given enclosure (Rule #1).
     *
     * @throws HttpResponseException if the animal cannot survive
     */
    protected function validateSurvivalRule(Animal $animal, Enclosure $enclosure): void
    {
        if (! $animal->canSurviveIn($enclosure->type)) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Animal cannot survive in this enclosure type.',
                    'errors' => [
                        'enclosure_type' => [
                            "The animal's preferred environment ({$animal->preferred_environment}) does not match the enclosure type ({$enclosure->type}).",
                        ],
                    ],
                ], 422)
            );
        }
    }

    /**
     * Validate that an enclosure has available capacity (Rule #2).
     *
     * @throws HttpResponseException if the enclosure is at capacity
     */
    protected function validateCapacityRule(Enclosure $enclosure): void
    {
        if ($enclosure->isAtCapacity()) {
            throw new HttpResponseException(
                response()->json([
                    'message' => 'Enclosure is at maximum capacity.',
                    'errors' => [
                        'capacity' => [
                            "The enclosure has reached its maximum capacity of {$enclosure->capacity} animals.",
                        ],
                    ],
                ], 422)
            );
        }
    }
}
