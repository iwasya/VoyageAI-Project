<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateTripsTable extends Migration {
    public function up() {
        Schema::create('trips', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('destination');
            $table->decimal('budget', 10, 2);
            $table->integer('duration');
            $table->date('start_date');
            $table->date('end_date');
            $table->foreign('user_id')->refersTo('id', 'users')->onDelete('cascade');
            $table->timestamps();
        });
    }

    public function down() {
        Schema::dropIfExists('trips');
    }
}