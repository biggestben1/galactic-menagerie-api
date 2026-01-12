<?php

use App\Models\Enclosure;

it('can list all enclosures', function () {
    $enclosures = Enclosure::factory()->count(3)->create();

    $response = $this->getJson('/api/enclosures');

    $response->assertSuccessful()
        ->assertJsonCount(3)
        ->assertJsonStructure([
            '*' => ['id', 'name', 'type', 'capacity', 'created_at', 'updated_at'],
        ]);
});

it('can create an enclosure', function () {
    $data = [
        'name' => 'Volcanic Dome',
        'type' => 'Volcanic',
        'capacity' => 5,
    ];

    $response = $this->postJson('/api/enclosures', $data);

    $response->assertCreated()
        ->assertJsonFragment([
            'name' => 'Volcanic Dome',
            'type' => 'Volcanic',
            'capacity' => 5,
        ]);

    $this->assertDatabaseHas('enclosures', $data);
});

it('can show a specific enclosure', function () {
    $enclosure = Enclosure::factory()->create();

    $response = $this->getJson("/api/enclosures/{$enclosure->id}");

    $response->assertSuccessful()
        ->assertJsonFragment([
            'id' => $enclosure->id,
            'name' => $enclosure->name,
            'type' => $enclosure->type,
            'capacity' => $enclosure->capacity,
        ]);
});

it('validates required fields when creating an enclosure', function () {
    $response = $this->postJson('/api/enclosures', []);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['name', 'type', 'capacity']);
});

it('validates capacity is a positive integer', function () {
    $response = $this->postJson('/api/enclosures', [
        'name' => 'Test Enclosure',
        'type' => 'Volcanic',
        'capacity' => -1,
    ]);

    $response->assertUnprocessable()
        ->assertJsonValidationErrors(['capacity']);
});
