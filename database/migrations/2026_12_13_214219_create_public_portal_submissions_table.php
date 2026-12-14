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
        Schema::create('public_portal_submissions', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['Complaint', 'Lost Item Report', 'Found Item Report']);
            $table->string('title');
            $table->string('category');
            $table->text('description');
            $table->string('location')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('identifier', 80)->nullable();
            $table->string('status')->default('Submitted');
            $table->text('security_response')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('public_portal_submissions');
    }
};
