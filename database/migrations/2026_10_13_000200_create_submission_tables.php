<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donations', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('mobile', 20);
            $table->string('email')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('purpose', 60);
            $table->string('pan_number', 10)->nullable(); // only needed for 80G receipts
            $table->string('city')->nullable();
            $table->text('message')->nullable();
            $table->string('payment_method', 30)->nullable(); // bank_transfer | upi | cash | cheque
            $table->string('reference_no')->nullable();
            $table->string('status', 20)->default('pending')->index(); // pending | received | cancelled
            $table->text('admin_note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('admission_enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('student_name');
            $table->string('guardian_name')->nullable();
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 10)->nullable();
            $table->string('city')->nullable();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('course_name')->nullable();
            $table->string('previous_education')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new')->index(); // new | contacted | admitted | rejected
            $table->text('admin_note')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->boolean('is_read')->default(false)->index();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('admission_enquiries');
        Schema::dropIfExists('donations');
    }
};
