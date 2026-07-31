<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ApiService {
    protected $openAiApiKey;
    protected $ollamaUrl;

    public function __construct() {
        $this->openAiApiKey = env('OPENAI_API_KEY');
        $this->ollamaUrl = env('OLLAMA_URL', 'http://localhost:11434');
    }

    public function generateItinerary(array $params) {
        // Use OpenAI or Ollama to generate itinerary based on destination, budget, duration, interests
        $prompt = "Create a travel itinerary for {$params['destination']} with duration {$params['duration']} days and budget \${$params['budget']}. Interests: " . implode(', ', $params['interests'] ?? ['sightseeing', 'food']);

        return $this->callOpenAi($prompt);
    }

    public function chat(array $params) {
        // Chat interface for travel assistance
        $message = $params['message'];
        if ($params['conversation_id']) {
            // Load conversation history
        }

        return $this->callOpenAi("Travel assistant: {$message}");
    }

    private function callOpenAi(string $prompt) {
        $response = Http::withToken($this->openAiApiKey)
            ->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4-turbo',
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'temperature' => 0.7,
            ]);

        return $response->json()['choices'][0]['message']['content'];
    }
}