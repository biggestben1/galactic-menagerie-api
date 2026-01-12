<?php

use App\Models\Animal;
use App\Models\Enclosure;

it('can list all animals', function () {
    $animals = Animal::factory()->count(3)->create();

    $response = $this->getJson('/api/animals');

    $response->assertSuccessful()
        ->assertJsonCount(3)
        ->assertJsonStructure([
            '*' => ['id', 'species', 'preferred_environment', 'name', 'enclosure_id', 'created_at', 'updated_at'],
        ]);
});

it('can create an animal', function () {
    $data = [
        'species' => 'Magma-Crab',
        'preferred_environment' => 'Volcanic',
        'name' => 'Flamey',
    ];

    $response = $this->postJson('/api/animals', $data);

    $response->assertCreated()
        ->assertJsonFragment([
            'species' => 'Magma-Crab',
            'preferred_environment' => 'Volcanic',
            'name' => 'Flamey',
        ]);

    $this->assertDatabaseHas('animals', $data);
});

it('can show a specific animal', function () {
    $animal = Animal::factory()->create();

    $response = $this->getJson("/api/animals/{$animal->id}");

    $response->assertSuccessful()
        ->assertJsonFragment([
            'id' => $animal->id,
            'species' => $animal->species,
            'preferred_environment' => $animal->preferred_environment,
            'name' => $animal->name,
        ]);
});

it('can assign an animal to a compatible enclosure', function () {
    $enclosure = Enclosure::factory()->create([
        'type' => 'Volcanic',
        'capacity' => 3,
    ]);

    $animal = Animal::factory()->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => null,
    ]);

    $response = $this->postJson("/api/animals/{$animal->id}/assign", [
        'enclosure_id' => $enclosure->id,
    ]);

    $response->assertSuccessful();

    $this->assertDatabaseHas('animals', [
        'id' => $animal->id,
        'enclosure_id' => $enclosure->id,
    ]);
});

it('prevents assigning an animal to an incompatible enclosure', function () {
    $enclosure = Enclosure::factory()->create([
        'type' => 'Tundra',
    ]);

    $animal = Animal::factory()->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => null,
    ]);

    $response = $this->postJson("/api/animals/{$animal->id}/assign", [
        'enclosure_id' => $enclosure->id,
    ]);

    $response->assertUnprocessable()
        ->assertJson([
            'message' => 'Animal cannot survive in this enclosure type.',
        ])
        ->assertJsonValidationErrors(['enclosure_type']);

    $this->assertDatabaseHas('animals', [
        'id' => $animal->id,
        'enclosure_id' => null,
    ]);
});

it('prevents assigning an animal to a full enclosure', function () {
    $enclosure = Enclosure::factory()->create([
        'type' => 'Volcanic',
        'capacity' => 2,
    ]);

    // Fill the enclosure to capacity
    Animal::factory()->count(2)->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => $enclosure->id,
    ]);

    $animal = Animal::factory()->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => null,
    ]);

    $response = $this->postJson("/api/animals/{$animal->id}/assign", [
        'enclosure_id' => $enclosure->id,
    ]);

    $response->assertUnprocessable()
        ->assertJson([
            'message' => 'Enclosure is at maximum capacity.',
        ])
        ->assertJsonValidationErrors(['capacity']);

    $this->assertDatabaseHas('animals', [
        'id' => $animal->id,
        'enclosure_id' => null,
    ]);
});

it('can transfer an animal between compatible enclosures', function () {
    $sourceEnclosure = Enclosure::factory()->create([
        'type' => 'Volcanic',
        'capacity' => 5,
    ]);

    $targetEnclosure = Enclosure::factory()->create([
        'type' => 'Volcanic',
        'capacity' => 5,
    ]);

    $animal = Animal::factory()->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => $sourceEnclosure->id,
    ]);

    $response = $this->postJson("/api/animals/{$animal->id}/transfer", [
        'target_enclosure_id' => $targetEnclosure->id,
    ]);

    $response->assertSuccessful();

    $this->assertDatabaseHas('animals', [
        'id' => $animal->id,
        'enclosure_id' => $targetEnclosure->id,
    ]);
});

it('prevents transferring an animal to an incompatible enclosure', function () {
    $sourceEnclosure = Enclosure::factory()->create([
        'type' => 'Volcanic',
        'capacity' => 5,
    ]);

    $targetEnclosure = Enclosure::factory()->create([
        'type' => 'Tundra',
        'capacity' => 5,
    ]);

    $animal = Animal::factory()->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => $sourceEnclosure->id,
    ]);

    $response = $this->postJson("/api/animals/{$animal->id}/transfer", [
        'target_enclosure_id' => $targetEnclosure->id,
    ]);

    $response->assertUnprocessable()
        ->assertJson([
            'message' => 'Animal cannot survive in this enclosure type.',
        ])
        ->assertJsonValidationErrors(['enclosure_type']);

    $this->assertDatabaseHas('animals', [
        'id' => $animal->id,
        'enclosure_id' => $sourceEnclosure->id,
    ]);
});

it('prevents transferring an animal to a full enclosure', function () {
    $sourceEnclosure = Enclosure::factory()->create([
        'type' => 'Volcanic',
        'capacity' => 5,
    ]);

    $targetEnclosure = Enclosure::factory()->create([
        'type' => 'Volcanic',
        'capacity' => 2,
    ]);

    // Fill the target enclosure to capacity
    Animal::factory()->count(2)->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => $targetEnclosure->id,
    ]);

    $animal = Animal::factory()->create([
        'preferred_environment' => 'Volcanic',
        'enclosure_id' => $sourceEnclosure->id,
    ]);

    $response = $this->postJson("/api/animals/{$animal->id}/transfer", [
        'target_enclosure_id' => $targetEnclosure->id,
    ]);

    $response->assertUnprocessable()
        ->assertJson([
            'message' => 'Enclosure is at maximum capacity.',
        ])
        ->assertJsonValidationErrors(['capacity']);

    $this->assertDatabaseHas('animals', [
        'id' => $animal->id,
        'enclosure_id' => $sourceEnclosure->id,
    ]);
});

it('validates required fields when creating an animal', function () {
    $response = $this->postJson('/api/animals', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['species', 'preferred_environment', 'name']);
});

it('validates enclosure exists when assigning', function () {
    $animal = Animal::factory()->create();

    $response = $this->postJson("/api/animals/{$animal->id}/assign", [
        'enclosure_id' => 99999,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['enclosure_id']);
});

it('validates target enclosure exists when transferring', function () {
    $animal = Animal::factory()->create();

    $response = $this->postJson("/api/animals/{$animal->id}/transfer", [
        'target_enclosure_id' => 99999,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['target_enclosure_id']);
});
