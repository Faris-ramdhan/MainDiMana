<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->integer('price');
            $table->integer('quota');
            $table->integer('sold_count')->default(0);
            $table->integer('reserved_count')->default(0);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE ticket_types ADD CONSTRAINT chk_ticket_types_price CHECK (price >= 0)');
        DB::statement('ALTER TABLE ticket_types ADD CONSTRAINT chk_ticket_types_quota CHECK (quota >= 0)');
        DB::statement('ALTER TABLE ticket_types ADD CONSTRAINT chk_ticket_types_sold_count CHECK (sold_count >= 0)');
        DB::statement('ALTER TABLE ticket_types ADD CONSTRAINT chk_ticket_types_reserved_count CHECK (reserved_count >= 0)');
        DB::statement('ALTER TABLE ticket_types ADD CONSTRAINT chk_ticket_types_stock CHECK (sold_count + reserved_count <= quota)');
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_types');
    }
};
