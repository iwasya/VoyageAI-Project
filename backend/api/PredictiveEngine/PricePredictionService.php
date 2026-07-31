<?php

namespace\Api\PredictiveEngine;

use App\Models\Trip;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class PricePredictionService {
    protected $modelEndpoint;
    protected $apiKeys;

    public function __construct() {
        $this->modelEndpoint = env('PREDICTION_MODEL_ENDPOINT', 'http://ml-service:8000/predict');
        $this->apiKeys = [
            'primary' => env('ML_API_KEY_PRIMARY'),
            'backup' => env('ML_API_KEY_BACKUP'),
        ];
    }

    /**
     * Predict final trip cost based on budget and destination
     */
    public function predictFinalCost(Trip $trip): array {
        $cacheKey = "price_pred_{$trip->id}";
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $features = $this->extractFeatures($trip);

        $prediction = $this->callModelApi($features);

        $result = [
            'predicted_total_cost' => $prediction['cost_estimate'],
            'confidence_score' => $prediction['confidence'],
            'breakdown' => $prediction['breakdown'],
            'currency' => $trip->currency,
            'prediction_date' => now()->toIsoString(),
            'model_version' => $prediction['model_version'],
            'recommendations' => $this->generateRecommendations($trip, $prediction),
        ];

        Cache::put($cacheKey, $result, now()->addHours(24));

        return $result;
    }

    /**
     * Predict optimal booking time for flights/hotels
     */
    public function predictOptimalBookingTime(Trip $trip): array {
        $cacheKey = "optimal_booking_{$trip->id}";
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $features = [
            'destination' => $trip->destination,
            'departure_month' => strtotime($trip->start_date) > 0 ? date('m', $trip->start_date) : null,
            'duration_days' => $trip->duration,
            'traveler_count' => $trip->attributes['travelers'] ?? 1,
            'seasonality' => $this->getSeasonality($trip->destination, $trip->start_date),
        ];

        $response = $this->callModelApi('/predict-booking-time', $features);

        $result = [
            'optimal_booking_window_days' => $response['window_days'],
            'expected_price_savings_percentage' => $response['savings_percent'],
            'best_booking_source' => $response['best_channel'],
            'price_trend' => $response['trend'],
        ];

        Cache::put($cacheKey, $result, now()->addDays(7));

        return $result;
    }

    /**
     * Personalize itinerary recommendations based on user preferences
     */
    public function personalizeItinerary(Trip $trip, array $userPreferences): array {
        $features = [
            'itinerary_data' => $this->fetchPastItineraries($trip->user_id),
            'preferences' => $userPreferences,
            'budget_context' => [
                'total_budget' => $trip->budget,
                'current_spending' => Expense::where('trip_id', $trip->id)->sum('amount'),
                'remaining_budget' => $trip->budget - Expense::where('trip_id', $trip->id)->sum('amount'),
            ],
            'time_context' => [
                'days_remaining' => now()->diffInDays($trip->end_date),
                'is_peak_season' => $this->isPeakSeason($trip->destination, $trip->start_date),
            ],
        ];

        $personalized = $this->callPersonalizationModel($features);

        return [
            'recommended_activities' => $personalized['top_activities'],
            'optimized_schedule' => $personalized['optimized_timeline'],
            'budget_adjustments' => $personalized['budget_allocations'],
            'confidence_level' => $personalized['confidence'],
        ];
    }

    private function extractFeatures(Trip $trip): array {
        return [
            'destination' => $trip->destination,
            'duration_days' => $trip->duration,
            'budget' => $trip->budget,
            'start_date' => $trip->start_date,
            'end_date' => $trip->end_date,
            'user_type' => $this->getUserType($trip->user_id),
            'past_behavior' => $this->getUserHistoricalData($trip->user_id),
            'seasonality' => $this->getSeasonality($trip->destination, $trip->start_date),
            'trip_purpose' => $this->classifyTripPurpose($trip),
        ];
    }

    private function callModelApi(array $features, string $endpoint = '/predict'): array {
        $key = $this->apiKeys['primary'];

        try {
            $response = Http::withHeader('Authorization', 'Bearer ' . $key)
                ->post($this->modelEndpoint . $endpoint, json_encode($features))
                ->timeout(15);

            if (!$response->ok()) {
                $response = Http::withHeader('Authorization', 'Bearer ' . $this->apiKeys['backup'])
                    ->post($this->modelEndpoint . $endpoint, json_encode($features))
                    ->timeout(15);
            }

            return $response->json();
        } catch (\Exception $e) {
            return $this->fallbackHeuristicPrediction($features);
        }
    }

    private function fallbackHeuristicPrediction(array $features): array {
        $baseRate = $this->getDestinationBaseRate($features['destination']);
        $adjustment = $this->calculateSeasonalAdjustment($features);

        return [
            'cost_estimate' => round($features['budget'] * (1 + $adjustment), 2),
            'confidence' => 0.65,
            'breakdown' => [
                'accommodation' => round($features['budget'] * 0.35, 2),
                'food' => round($features['budget'] * 0.25, 2),
                'activities' => round($features['budget'] * 0.20, 2),
                'transportation' => round($features['budget'] * 0.15, 2),
                'miscellaneous' => round($features['budget'] * 0.05, 2),
            ],
            'model_version' => 'heuristic-v1',
            'recommendations' => [],
        ];
    }

    private function getDestinationBaseRate(string $destination): float {
        $rates = [
            'Tokyo' => 0.15,
            'Paris' => 0.12,
            'New York' => 0.18,
            'London' => 0.14,
            'Bali' => 0.08,
            'Sydney' => 0.16,
            'Rio de Janeiro' => 0.10,
            'Cape Town' => 0.09,
            'Reykjavik' => 0.20,
            'Bangkok' => 0.07,
        ];
        return $rates[$destination] ?? 0.10;
    }

    private function calculateSeasonalAdjustment(array $features): float {
        $month = date('m', strtotime($features['start_date']));
        $isPeak = in_array($month, ['06', '07', '08', '12']);
        return $isPeak ? 0.15 : -0.05;
    }

    private function getUserType(int $userId): string {
        $pastTrips = Trip::where('user_id', $userId)->get();
        if ($pastTrips->avg('budget') > 3000) return 'luxury';
        if ($pastTrips->avg('duration') < 4) return 'short_trips';
        return 'regular';
    }

    private function getUserHistoricalData(int $userId): array {
        return [
            'avg_daily_spend' => Expense::where('user_id', $userId)->groupBy('date')->avg('amount'),
            'preferred_categories' => Expense::where('user_id', $userId)->groupBy('category')->sum('amount')
                ->sortDesc()->keys()->take(3)->toArray(),
            'booking_advance_days' => Trip::where('user_id', $userId)
                ->select(DB::raw('DATEDIFF(end_date, start_date) as advance'))
                ->avg('advance'),
        ];
    }

    private function getSeasonality(string $destination, string $startDate): string {
        $seasonalPatterns = [
            'Tokyo' => ['spring' => '03-05', 'summer' => '06-08', 'autumn' => '09-11', 'winter' => '12-02'],
            'Paris' => ['spring' => '03-05', 'summer' => '06-08', 'autumn' => '09-11', 'winter' => '12-02'],
            'Bali' => ['dry' => '05-09', 'rainy' => '10-04'],
            'Sydney' => ['summer' => '12-02', 'winter' => '06-08'],
        ];

        $month = date('m', strtotime($startDate));
        foreach ($seasonalPatterns[$destination] ?? [] as $season => $months) {
            if (strpos("{$months}", $month) !== false) {
                return $season;
            }
        }
        return 'regular';
    }

    private function classifyTripPurpose(Trip $trip): string {
        $items = ItineraryItem::whereHas('day.trip', function ($q) use ($trip) {
            $q->where('id', $trip->id);
        })->pluck('category');

        $purposeMap = [
            'restaurant' => 'foodie',
            'museum' => 'culture',
            'adventure' => 'activity',
            'hotel' => 'relaxation',
            'shopping' => 'shopper',
            'church' => 'religious',
        ];

        $purposes = $items->map(function ($cat) use ($purposeMap) {
            return $purposeMap[$cat] ?? 'general';
        });

        $mostCommon = $purposes->mode();
        return $mostCommon === $purposes->count() ? 'solo' : $mostCommon;
    }

    private function generateRecommendations(Trip $trip, array $prediction): array {
        $recommendations = [];

        if ($prediction['confidence'] < 0.7) {
            $recommendations[] = 'Consider manual review of budget allocation - model confidence low';
        }

        if (isset($prediction['breakdown']['food'])) {
            $foodRatio = $prediction['breakdown']['food'] / $trip->budget;
            if ($foodRatio > 0.3) {
                $recommendations[] = 'Food expenses may exceed typical ratio - consider adjusting dining budget';
            }
        }

        return array_slice($recommendations, 0, 3);
    }

    private function fetchPastItineraries(int $userId): array {
        return Trip::where('user_id', $userId)
            ->with('itineraryDays.items')
            ->where('status', 'completed')
            ->limit(5)
            ->get()
            ->map(function ($trip) {
                return [
                    'destination' => $trip->destination,
                    'duration' => $trip->duration,
                    'spending_pattern' => $trip->expenses->sum('amount') / $trip->duration,
                    'popular_activities' => $trip->itineraryDays->flatMap(fn($day) => $day->items->pluck('category')->unique()->take(3)->toArray()),
                ];
            })
            ->toArray();
    }

    private function callPersonalizationModel(array $features): array {
        try {
            $response = Http::withToken(env('PERSONALIZATION_API_KEY'))
                ->post('https://personalization.api.example.com/v1/recommend', json_encode($features))
                ->timeout(10);

            return $response->json();
        } catch (\Exception $e) {
            return $this->fallbackPersonalization($features);
        }
    }

    private function fallbackPersonalization(array $features): array {
        $defaultActivities = ['sightseeing', 'food', 'history'];
        $budgetAllocation = [
            'activities' => min(0.3, $features['budget_context']['remaining_budget'] / $features['budget']),
            'accommodation' => 0.35,
            'transportation' => 0.15,
            'food' => 0.20,
            'shopping' => 0.10,
        ];

        return [
            'top_activities' => $defaultActivities,
            'optimized_schedule' => $this->generateDailySchedule($features['duration_days']),
            'budget_allocations' => $budgetAllocation,
            'confidence' => 0.5,
        ];
    }

    private function generateDailySchedule(int $days): array {
        $schedule = [];
        for ($day = 1; $day <= $days; $day++) {
            $schedule["day_$day"] = [
                morning => 'morning activity',
                afternoon => 'afternoon exploration',
                evening => 'dinner & relaxation',
            ];
        }
        return $schedule;
    }

    private function isPeakSeason(string $destination, string $startDate): bool {
        $peakMonths = ['06', '07', '08', '12'];
        return in_array(date('m', strtotime($startDate)), $peakMonths);
    }
}