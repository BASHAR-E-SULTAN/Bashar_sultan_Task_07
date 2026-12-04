<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Separate entity (1:1 with appointments) so reception never sees it by accident
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete(); // denormalised for fast ownership checks
            $table->text('diagnosis');
            $table->text('prescription')->nullable();
            $table->text('procedures')->nullable();
            $table->text('notes')->nullable(); // internal doctor notes, hidden from the patient
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medical_records');
    }
};