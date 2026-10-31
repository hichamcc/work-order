<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Trucks flagged for inspection.
     *
     * Like trailers this is a manual flag rather than anything Mapon can tell
     * us, but an inspection is tied to a country and a date, so both are kept
     * alongside the note.
     */
    public function up(): void
    {
        Schema::create('truck_inspections', function (Blueprint $table) {
            $table->id();
            $table->string('truck_number')->unique();
            $table->boolean('needs_inspection')->default(false);
            $table->string('country', 64)->nullable();
            $table->date('inspection_date')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('flagged_at')->nullable();
            $table->foreignId('flagged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_inspected_at')->nullable();
            $table->timestamps();

            $table->index('needs_inspection');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_inspections');
    }
};
