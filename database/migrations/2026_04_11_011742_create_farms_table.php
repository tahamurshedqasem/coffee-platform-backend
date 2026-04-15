<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('farms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('location');
            $table->string('region');
            $table->decimal('size', 8, 2); // hectares
            $table->integer('trees_count')->default(0);
            $table->string('coffee_variety');
            $table->integer('elevation')->nullable();
            $table->string('soil_type')->nullable();
            $table->enum('status', ['active', 'pending', 'inactive'])->default('pending');
            $table->boolean('verified')->default(false);
            $table->text('description')->nullable();
            $table->json('images')->nullable();
            $table->json('certifications')->nullable();
            $table->decimal('latitude', 10, 8)->nullable();
            $table->decimal('longitude', 11, 8)->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('farms');
    }
};