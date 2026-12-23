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
        Schema::create('book_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->enum('file_type', [
                'manuscript_original',
                'image_assets',
                'reference_doc',
            ])->default('manuscript_original');
            $table->string('original_filename');
            $table->string('storage_path');
            $table->unsignedBigInteger('file_size_bytes');
            $table->timestamps();

            $table->index(['book_id', 'file_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_files');
    }
};
