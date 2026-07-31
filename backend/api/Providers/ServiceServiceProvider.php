<?php

namespace Api\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\AIService;
use App\Services\WeatherService;
use App\Services\MapsService;
use App\Services\PaymentService;

class ServiceServiceProvider extends ServiceProvider {
    public function register() {
        $this->singleton(AIService::class, function () {
            return new AIService(
                env('OPENAI_API_KEY'),
                env('OLLAMA_URL', 'http://ollama:11434')
            );
        });

        $this->singleton(WeatherService::class, function () {
            return new WeatherService(env('OPENWEATHER_API_KEY'));
        });

        $this->singleton(MapsService::class, function () {
            return new MapsService(env('GOOGLE_MAPS_API_KEY'));
        });

        $this->singleton(PaymentService::class, function () {
            return new PaymentService(env('STRIPE_SECRET_KEY'));
        });
    }

    public function boot() {
        // Service registration hooks
    }
}