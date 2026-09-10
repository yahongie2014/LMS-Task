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
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('meeting_id')->nullable()->index(); // Zoom Meeting ID
            $table->string('topic');
            $table->text('agenda')->nullable();
            $table->tinyInteger('type')->default(2); // 1: instant, 2: scheduled, 3: recurring (no fixed time), 8: recurring (fixed time)
            $table->timestamp('start_time')->nullable();
            $table->integer('duration')->default(60); // minutes
            $table->string('timezone')->default('UTC');
            $table->string('password')->nullable();
            $table->text('start_url')->nullable(); // Host start URL
            $table->text('join_url')->nullable(); // Attendee join URL
            $table->json('settings')->nullable();
            $table->string('status')->default('waiting'); // waiting, started, finished, cancelled
            $table->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
