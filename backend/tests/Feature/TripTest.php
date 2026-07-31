<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TripTest extends TestCase {
    use RefreshDatabase;

    public function test_user_can_create_trip() {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/api/trips', [
            'destination' => 'Tokyo',
            'budget' => 5000,
            'duration' => 7,
            'start_date' => '2026-01-15',
            'end_date' => '2026-01-22',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('trips', [
            'user_id' => $user->id,
            'destination' => 'Tokyo',
        ]);
    }

    public function test_user_can_view_all_trips() {
        $user = User::factory()->create();
        $trips = User::factory(3)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->get('/api/trips');

        $response->assertStatus(200);
        $response->assertCount(3);
    }

    public function test_user_can_update_trip() {
        $user = User::factory()->create();
        $trip = \App\Models\Trip::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->put("/api/trips/{$trip->id}", [
            'destination' => 'New Destination',
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('trips', [
            'id' => $trip->id,
            'destination' => 'New Destination',
        ]);
    }

    public function test_user_can_delete_trip() {
        $user = User::factory()->create();
        $trip = \App\Models\Trip::factory()->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->delete("/api/trips/{$trip->id}");

        $response->assertStatus(200);
        $this->assertMissingTable('trips', ['id' => $trip->id]);
    }

    public function test_user_can_access_their_own_trip_only() {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $trip = \App\Models\Trip::factory()->create([
            'user_id' => $user2->id,
            'destination' => 'Secret Trip',
        ]);

        $response = $this->actingAs($user1)->get("/api/trips/{$trip->id}");

        $response->assertStatus(403);
    }
}