<?php

namespace App\Controllers;

use App\Services\WeatherService;
use Illuminate\Http\Response;

class WeatherController {
    private $weatherService;

    public function __construct(WeatherService $weatherService) {
        $this->weatherService = $weatherService;
    }

    public function getForecast($request) {
        $validated = $request->validate([
            'location' => 'required|string',
        ]);

        $forecast = $this->weatherService->getForecast($validated['location']);
        return new Response($forecast, 200);
    }
}