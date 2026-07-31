<?php

namespace App\Controllers;

use App\Models\Trip;
use Illuminate\Http\Response;

class TripController {
    public function index($request) {
        $trips = Trip::where('user_id', $request->user()->id)->get();
        return new Response($trips, 200);
    }

    public function store($request) {
        $validated = $request->validate([
            'destination' => 'required|string',
            'budget' => 'required|numeric',
            'duration' => 'required|integer',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
        ]);

        $trip = Trip::create([
            'user_id' => $request->user()->id,
            ...$validated,
        ]);

        return new Response($trip, 201);
    }

    public function show($id) {
        $trip = Trip::findOrFail($id);
        if ($trip->user_id !== auth()->user()->id) {
            return new Response(['error' => 'Unauthorized'], 403);
        }
        return new Response($trip, 200);
    }

    public function update($id, $request) {
        $trip = Trip::findOrFail($id);
        // Update logic...
        return new Response($trip, 200);
    }

    public function destroy($id) {
        $trip = Trip::findOrFail($id);
        $trip->delete();
        return new Response(['message' => 'Trip deleted'], 200);
    }
}