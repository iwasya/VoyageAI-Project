<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class MapsService {
    protected $googleMapsApiKey;

    public function __construct() {
        $this->googleMapsApiKey = env('GOOGLE_MAPS_API_KEY');
    }

    public function findNearby(string $location, string $type) {
        $response = Http::withQuery([
            'key' => $this->googleMapsApiKey,
            'query' => "$location $type",
        ])->get('https://maps.googleapis.com/maps/api/place/textsearch/json');

        return array_map(function($place) {
            return [
                'name' => $place['name'],
                'address' => $place['formatted_address'],
                'rating' => $place['rating'] ?? 0,
                'location' => $place['geometry']['location'],
            ];
        }, $response['results'] ?? []);
    }
}