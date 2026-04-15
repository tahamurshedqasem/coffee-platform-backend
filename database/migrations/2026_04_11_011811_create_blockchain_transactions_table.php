<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('blockchain_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_hash')->unique();
            $table->string('contract_address');
            $table->string('function_name');
            $table->json('parameters');
            $table->foreignId('user_id')->nullable()->constrained();
            $table->foreignId('batch_id')->nullable()->constrained();
            $table->enum('status', ['pending', 'confirmed', 'failed'])->default('pending');
            $table->decimal('gas_used', 10, 2)->nullable();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('blockchain_transactions');
    }
};