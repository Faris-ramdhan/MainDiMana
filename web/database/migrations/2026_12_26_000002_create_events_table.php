<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('poster_path')->nullable();
            $table->string('venue_name');
            $table->text('address');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->dateTime('start_time');
            $table->dateTime('end_time');
            $table->string('genre');
            $table->string('status')->default('draft');
            $table->char('gate_token_hash', 64)->nullable();
            $table->timestamps();

            $table->index(['status', 'end_time']);
            $table->index('genre');
        });

        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_time_range CHECK (end_time > start_time)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_latitude CHECK (latitude >= -90 AND latitude <= 90)');
        DB::statement('ALTER TABLE events ADD CONSTRAINT chk_events_longitude CHECK (longitude >= -180 AND longitude <= 180)');
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
