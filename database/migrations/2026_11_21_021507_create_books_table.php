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
        Schema::create('books', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('editorial_profile_id')
                ->nullable()
                ->constrained('editorial_profiles')
                ->nullOnDelete();
            $table->string('title');
            $table->string('author');
            $table->string('isbn', 32)->nullable()->index();
            $table->string('doi', 128)->nullable();
            $table->string('language', 15)->default('es');
            $table->enum('service_type', [
                'epub_simple',
                'academic_complex',
                'remediation_only',
                'audit_report',
            ])->default('epub_simple');
            $table->enum('status', [
                'submitted',
                'in_review',
                'in_production',
                'quality_assurance',
                'ready_for_download',
                'completed',
            ])->default('submitted');
            $table->text('client_notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('books');
    }
};
