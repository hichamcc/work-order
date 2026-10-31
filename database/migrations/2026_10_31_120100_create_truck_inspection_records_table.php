<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Completed inspections, so a truck's history can be looked back over the
     * same way oil services can.
     */
    public function up(): void
    {
        Schema::create('truck_inspection_records', function (Blueprint $table) {
            $table->id();
            $table->string('truck_number')->index();
            $table->string('country', 64)->nullable();
            $table->date('inspection_date')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('work_order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('inspected_at');
            $table->timestamps();

            $table->index(['truck_number', 'inspected_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('truck_inspection_records');
    }
};
