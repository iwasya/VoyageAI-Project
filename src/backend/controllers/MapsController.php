<?php

namespace App\Controllers;

use App\Services\MapsService;
use Illuminate\Http\Response;

class MapsController {
    private $mapsService;

    public function __construct(MapsService $mapsService) {
        $this->mapsService = $mapsService;
    }

    public function getLocations($request) {
        $validated = $request->validate([
            'location' => 'required|string',
            'type' => 'in:restaurant,hotel,attraction,natural',
        ]);

        $locations = $this->mapsService->findNearby(
            $validated['location'],
            $validated['type'] ?? 'restaurant'
        );

        return new Response($locations, 200);
    }
}