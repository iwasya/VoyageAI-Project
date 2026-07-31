<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Trip extends Model {
    protected $fillable = [
        'user_id', 'destination', 'budget',
        'duration', 'start_date', 'end_date',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function itineraryDays() {
        return $this->hasMany(ItineraryDay::class);
    }

    public function expenses() {
        return $this->hasMany(Expense::class);
    }
}
