<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WeatherService {
    protected $openWeatherApiKey;

    public function __construct() {
        $this->openWeatherApiKey = env('OPENWEATHER_API_KEY');
    }

    public function getForecast(string $location) {
        $response = Http::get('https://api.openweathermap.org/data/2.5/weather', [
            'q' => $location,
            'appid' => $this->openWeatherApiKey,
            'units' => 'metric',
        ]);

        return [
            'city' => $response['name'],
            'temperature' => $response['main']['temp'],
            'description' => $response['weather'][0]['description'],
            'humidity' => $response['main']['humidity'],
            'wind_speed' => $response['wind']['speed'],
        ];
    }
}