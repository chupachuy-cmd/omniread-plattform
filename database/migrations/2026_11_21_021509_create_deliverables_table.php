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
        Schema::create('deliverables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('book_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('title');
            $table->enum('type', [
                'epub_file',
                'audit_report_html',
                'audit_pdf',
                'onix_xml',
            ]);
            $table->string('storage_path');
            $table->boolean('client_downloaded')->default(false);
            $table->timestamps();

            $table->index(['book_id', 'type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deliverables');
    }
};
