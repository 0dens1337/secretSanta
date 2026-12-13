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
        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('draw_id')->constrained()->cascadeOnDelete();
            $table->string('telegram_id');
            $table->string('name');
            $table->text('wish')->nullable();
            $table->foreignId('recipient_id')->nullable()->constrained('participants')->nullOnDelete();
            $table->string('notification_status')->default('pending');
            $table->dateTime('notification_claimed_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['draw_id', 'telegram_id']);
            $table->unique('recipient_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('participants');
    }
};
