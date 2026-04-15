<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('farm_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->decimal('quantity', 10, 2); // kg
            $table->decimal('quality_score', 5, 2)->default(0);
            $table->string('process_method');
            $table->date('harvest_date');
            $table->text('notes')->nullable();
            $table->json('tasting_notes')->nullable();
            $table->string('roast_level')->nullable();
            $table->string('blockchain_hash')->nullable();
            $table->string('qr_code')->nullable();
            $table->boolean('blockchain_verified')->default(false);
            $table->enum('status', ['pending', 'active', 'completed', 'archived'])->default('pending');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('batches');
    }
};