<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('job_id')->unique(); // SQS Job tracking ke liye
    $table->string('status')->default('processing'); // processing, completed, failed

    // AI se nikla hua data (Nullable kyunki shuru me khali hoga)
    $table->string('name')->nullable();
    $table->string('address')->nullable();
    $table->decimal('price', 12, 2)->nullable();
    $table->decimal('asking_price', 12, 2)->nullable();

    $table->text('raw_input'); // User ka asli text ya audio-text
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('properties');
    }
};
