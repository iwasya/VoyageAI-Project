<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateItineraryItemsTable extends Migration {
    public function up() {
        Schema::create('itinerary_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('itinerary_day_id');
            $table->string('title');
            $table->string('location');
            $table->time('start_time');
            $table->time('end_time');
            $table->foreign('itinerary_day_id')->refersTo('id', 'itinerary_days')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('itinerary_items');
    }
}