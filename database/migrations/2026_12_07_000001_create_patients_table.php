<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Identity and contact columns stay nullable at the database level so an
     * emergency (IGD) patient can be registered with minimal data. The
     * PatientRequest enforces which fields are required once a record is
     * marked complete.
     */
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_no', 6)->unique();
            $table->string('nik', 16)->nullable()->unique();
            $table->string('full_name', 120);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->unsignedTinyInteger('estimated_age')->nullable();
            $table->enum('gender', ['male', 'female']);
            $table->text('address')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->enum('blood_type', ['A', 'B', 'AB', 'O'])->nullable();
            $table->string('religion', 50)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->string('occupation', 100)->nullable();
            $table->string('emergency_contact_name', 100)->nullable();
            $table->string('emergency_contact_phone', 20)->nullable();
            $table->enum('insurance_type', ['none', 'bpjs', 'insurance'])->default('none');
            $table->string('insurance_no', 30)->nullable();
            $table->boolean('is_incomplete')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index('full_name');
            $table->index('birth_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};
