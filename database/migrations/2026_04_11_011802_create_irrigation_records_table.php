<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('irrigation_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('water_amount', 10, 2); // liters
            $table->integer('duration'); // minutes
            $table->decimal('soil_moisture', 5, 2);
            $table->decimal('temperature', 5, 2);
            $table->decimal('humidity', 5, 2);
            $table->string('recommendation_id')->nullable();
            $table->decimal('ai_confidence', 5, 2)->nullable();
            $table->string('blockchain_hash')->nullable();
            $table->boolean('blockchain_recorded')->default(false);
            $table->timestamp('applied_at');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('irrigation_records');
    }
};