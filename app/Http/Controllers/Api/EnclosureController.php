<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEnclosureRequest;
use App\Models\Enclosure;
use Illuminate\Http\JsonResponse;

class EnclosureController extends Controller
{
    // Get all enclosures
    public function index(): JsonResponse
    {
        $enclosures = Enclosure::with('animals')->get();

        return response()->json($enclosures);
    }

    // Create a new enclosure
    public function store(StoreEnclosureRequest $request): JsonResponse
    {
        $enclosure = Enclosure::create($request->validated());

        return response()->json($enclosure, 201);
    }

    // Get a specific enclosure
    public function show(Enclosure $enclosure): JsonResponse
    {
        $enclosure->load('animals');

        return response()->json($enclosure);
    }
}
