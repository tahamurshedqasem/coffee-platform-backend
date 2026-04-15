<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('ai_predictions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->onDelete('cascade');
            $table->string('prediction_type'); // irrigation, quality, yield
            $table->json('input_data');
            $table->json('output_data');
            $table->decimal('confidence', 5, 2);
            $table->string('model_version');
            $table->boolean('applied')->default(false);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('ai_predictions');
    }
};