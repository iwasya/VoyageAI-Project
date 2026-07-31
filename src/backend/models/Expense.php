<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model {
    protected $fillable = [
        'trip_id', 'category', 'amount',
    ];

    public function trip() {
        return $this->belongsTo(Trip::class);
    }
}
