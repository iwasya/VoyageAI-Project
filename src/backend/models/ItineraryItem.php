<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItineraryItem extends Model {
    protected $fillable = [
        'itinerary_day_id', 'title', 'location',
        'start_time', 'end_time',
    ];

    public function day() {
        return $this->belongsTo(ItineraryDay::class);
    }
}
