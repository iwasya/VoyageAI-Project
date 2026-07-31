<?php

namespace AppWorkers;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use OpenAI\Client as OpenAIClient;
use GuzzleHttp\Client as HttpClient;

class AIWorker implements ShouldQueue {
    use Queueable;

    protected $model;
    protected $prompt;
    protected $conversationId;

    public function __construct(string $model, string $prompt, ?string $conversationId = null) {
        $this->model = $model;
        $this->prompt = $prompt;
        $this->conversationId = $conversationId;
        $this->onQueue('ai');
    }

    public function handle() {
        $openAi = new OpenAIClient([
            'api_key' => env('OPENAI_API_KEY'),
            'timeout' => 30,
        ]);

        try {
            $response = $openAi->chat()->create([
                'model' => $this->model,
                'messages' => [
                    ['role' => 'user', 'content' => $this->prompt],
                ],
                'temperature' => 0.7,
                'max_tokens' => 2000,
            ]);

            $result = $response['choices'][0]['message']['content'];

            // Store result in cache or database
            $cacheKey = $this->conversationId ?? 'rand_' . rand();
            \Cache::put("ai_result_{$cacheKey}", $result, now()->addHours(24));

            return ['status' => 'success', 'data' => $result];

        } catch (\Exception $e) {
            // Try Ollama fallback if OpenAI fails
            $ollamaResponse = $this->callOllamaFallback($this->prompt);
            if ($ollamaResponse) {
                return ['status' => 'success_with_fallback', 'data' => $ollamaResponse];
            }

            throw $e;
        }
    }

    private function callOllamaFallback(string $prompt): ?string {
        $httpClient = new HttpClient(['base_url' => env('OLLAMA_URL', 'http://ollama:11434')]);

        try {
            $response = $httpClient->post('/api/generate', [
                'json' => [
                    'model' => 'llama3',
                    'prompt' => $prompt,
                ],
            ]);

            return json_decode($response->getBody())->response;
        } catch (\Exception $e) {
            \Log::error('Ollama fallback failed', ['error' => $e->getMessage()]);
            return null;
        }
    }
}