<?php

namespace App\Controllers;

use App\Services\AIService;
use Illuminate\Http\Response;

class AiController {
    private $aiService;

    public function __construct(AIService $aiService) {
        $this->aiService = $aiService;
    }

    public function generateItinerary($request) {
        $validated = $request->validate([
            'destination' => 'required|string',
            'budget' => 'required|numeric',
            'duration' => 'required|integer',
            'interests' => 'array',
        ]);

        $itinerary = $this->aiService->generateItinerary([
            'destination' => $validated['destination'],
            'budget' => $validated['budget'],
            'duration' => $validated['duration'],
            'interests' => $validated['interests'] ?? [],
        ]);

        return new Response($itinerary, 200);
    }

    public function chat($request) {
        $validated = $request->validate([
            'message' => 'required|string',
            'conversation_id' => 'nullable|string',
        ]);

        $response = $this->aiService->chat([
            'message' => $validated['message'],
            'conversation_id' => $validated['conversation_id'],
        ]);

        return new Response($response, 200);
    }
}