<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->morphs('documentable');
            $table->string('type', 32);
            $table->string('direction', 16)->default('inbound');
            $table->string('status', 24)->default('received');
            $table->unsignedInteger('version')->default(1);
            $table->string('storage_path');
            $table->string('original_filename');
            $table->string('mime', 128);
            $table->unsignedBigInteger('size_bytes');
            $table->char('checksum_sha256', 64);
            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->boolean('client_visible')->default(true);
            $table->date('retention_until')->nullable();
            $table->boolean('legal_hold')->default(false);
            $table->foreignId('superseded_by_id')
                ->nullable()
                ->constrained('documents')
                ->nullOnDelete();
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(
                ['documentable_type', 'documentable_id', 'type', 'version'],
                'documents_unique_version',
            );
            $table->index(['type', 'status']);
            $table->index('checksum_sha256');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
