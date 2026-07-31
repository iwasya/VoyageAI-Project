<?php

namespace App\Api\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use App\Models\Trip;
use App\Services\AIService;

class TripController {
    private $aiService;

    public function __construct(AIService $aiService) {
        $this->aiService = $aiService;
    }

    public function index(Request $request) {
        $trips = $request->user()->trips()->with('itineraryDays.items', 'expenses')->get();
        return new Response($trips, 200);
    }

    public function store(Request $request) {
        $validator = Validator::make($request->all(), [
            'destination' => 'required|string|max:255',
            'budget' => 'required|numeric|min:10',
            'duration' => 'required|integer|min:1|max:365',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'interests' => 'array',
        ]);

        if ($validator->fails()) {
            return new Response(['errors' => $validator->errors()], 422);
        }

        $trip = $request->user()->trips()->create([
            'destination' => $request->destination,
            'budget' => $request->budget,
            'duration' => $request->duration,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        // Generate AI itinerary asynchronously via queue
        dispatch(new GenerateItineraryJob($trip, $request->all()));

        return new Response($trip, 201);
    }

    public function show(Request $request, $id) {
        $trip = $request->user()->trips()->with('itineraryDays.items', 'expenses')->findOrFail($id);
        return new Response($trip, 200);
    }

    public function update(Request $request, $id) {
        $trip = $request->user()->trips()->findOrFail($id);
        $trip->update($request->all());
        return new Response($trip, 200);
    }

    public function destroy(Request $request, $id) {
        $trip = $request->user()->trips()->findOrFail($id);
        $trip->delete();
        return new Response(['message' => 'Trip deleted'], 200);
    }

    public function generateItinerary(Request $request, $id) {
        $trip = $request->user()->trips()->findOrFail($id);
        $itinerary = $this->aiService->generateForTrip($trip->attributes);

        // Save itinerary to database...
        return new Response($itinerary, 200);
    }
}