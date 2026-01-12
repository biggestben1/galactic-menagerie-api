<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AssignAnimalToEnclosureRequest;
use App\Http\Requests\StoreAnimalRequest;
use App\Http\Requests\TransferAnimalRequest;
use App\Models\Animal;
use App\Models\Enclosure;
use App\Services\AnimalPlacementService;
use Illuminate\Http\JsonResponse;

class AnimalController extends Controller
{
    public function __construct(
        protected AnimalPlacementService $placementService
    ) {
    }

    // Get all animals
    public function index(): JsonResponse
    {
        $animals = Animal::with('enclosure')->get();

        return response()->json($animals);
    }

    // Create a new animal
    public function store(StoreAnimalRequest $request): JsonResponse
    {
        $animal = Animal::create($request->validated());

        return response()->json($animal, 201);
    }

    // Get a specific animal
    public function show(Animal $animal): JsonResponse
    {
        $animal->load('enclosure');

        return response()->json($animal);
    }

    // Put an animal in an enclosure (validates environment match and capacity)
    public function assignToEnclosure(
        AssignAnimalToEnclosureRequest $request,
        Animal $animal
    ): JsonResponse {
        $enclosure = Enclosure::findOrFail($request->validated()['enclosure_id']);

        $this->placementService->assignAnimalToEnclosure($animal, $enclosure);

        $animal->refresh();
        $animal->load('enclosure');

        return response()->json($animal);
    }

    // Move an animal to a different enclosure
    public function transfer(
        TransferAnimalRequest $request,
        Animal $animal
    ): JsonResponse {
        $targetEnclosure = Enclosure::findOrFail($request->validated()['target_enclosure_id']);

        $this->placementService->transferAnimal($animal, $targetEnclosure);

        $animal->refresh();
        $animal->load('enclosure');

        return response()->json($animal);
    }
}
