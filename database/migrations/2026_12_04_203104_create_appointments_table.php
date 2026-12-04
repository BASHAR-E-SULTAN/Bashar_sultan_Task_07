<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained()->restrictOnDelete();
            $table->foreignId('specialty_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            // Cast to the AppointmentStatus backed enum in the model:
            // pending, confirmed, arrived, completed, cancelled, no_show
            $table->string('status', 20)->default('pending');

            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancellation_reason')->nullable();
            $table->timestamps();

            // Generated column: only "active" appointments hold the slot.
            // cancelled / no_show => NULL, so the time becomes bookable again immediately.
            $table->dateTime('active_start')->nullable()->storedAs(
                "IF(status IN ('pending','confirmed','arrived','completed'), starts_at, NULL)"
            );

            // Last line of defence against concurrent bookings (NULLs never collide)
            $table->unique(['doctor_id', 'active_start'], 'uniq_doctor_active_slot');
            $table->unique(['patient_id', 'active_start'], 'uniq_patient_active_slot');

            $table->index(['doctor_id', 'starts_at']);
            $table->index(['patient_id', 'starts_at']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};