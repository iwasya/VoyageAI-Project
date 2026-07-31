<?php

namespace Tests\Unit;

use App\Services\AIService;
use Tests\TestCase;
use Illuminate\Support\Facades\Http;

class AIServiceTest extends TestCase {
    public function test_it_can_generate_trip_itinerary() {
        Http::fake();

        $aiService = new AISERVICE(env('OPENAI_API_KEY'));
        $response = $aiService->generateItinerary([
            'destination' => 'Paris',
            'budget' => 3000,
            'duration' => 5,
            'interests' => ['art', 'history'],
        ]);

        $this->assertArrayHasKey('days', $response);
        $this->assertIsArray($response['days']);
        $this->assertCount(5, $response['days']); // 5 days for a 5-day trip
    }

    public function test_it_handles_openai_error_fallback_to_ollama() {
        // Mock OpenAI failure
        Http::fake(function ($request) {
            return response(['error' => 'service unavailable'], 503);
        });

        // This should fallback to Ollama (implementation depends on service logic)
        $aiService = new AISERVICE(env('OPENAI_API_KEY'), env('OLLAMA_URL'));
        $response = $aiService->generateItinerary(['destination' => 'Tokyo', 'budget' => 2000, 'duration' => 3]);

        $this->assertIsArray($response);
        $this->assertArrayHasKey('itinerary', $response);
    }

    public function test_it_validates_parameters_before_generation() {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Destination is required');

        $aiService = new AISERVICE(null);
        $aiService->generateItinerary([
            // Missing destination parameter
            'budget' => 1000,
            'duration' => 3,
        ]);
    }
}