<?php

namespace App\Workers;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Models\Trip;
use App\Services\AIService;
use App\Models\ItineraryDay;
use App\Models\ItineraryItem;

class GenerateItineraryJob implements ShouldQueue {
    use Queueable;

    protected $trip;
    protected $params;

    public function __construct(Trip $trip, array $params) {
        $this->trip = $trip;
        $this->params = $params;
        $this->onQueue('itinerary');
    }

    public function handle(AIService $aiService) {
        try {
            // Call AI service to generate itinerary
            $itineraryData = $aiService->generateForTrip($this->params);

            // Create itinerary days and items
            foreach ($itineraryData['days'] as $dayIndex => $day) {
                $itineraryDay = ItineraryDay::create([
                    'trip_id' => $this->trip->id,
                    'day' => $dayIndex + 1,
                ]);

                foreach ($day['activities'] as $activity) {
                    ItineraryItem::create([
                        'itinerary_day_id' => $itineraryDay->id,
                        'title' => $activity['title'],
                        'location' => $activity['location'],
                        'start_time' => $activity['start_time'],
                        'end_time' => $activity['end_time'],
                    ]);
                }
            }

            // Trip is marked as processed
            $this->trip->update(['status' => 'itinerary_generated']);

        } catch (\Exception $e) {
            // Log error and retry or mark as failed
            \Log::error('Itinerary generation failed', [
                'trip_id' => $this->trip->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}