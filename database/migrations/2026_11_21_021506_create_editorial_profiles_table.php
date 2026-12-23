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
        Schema::create('editorial_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->string('publisher_brand');
            $table->string('default_language', 15)->default('es');
            $table->text('alt_text_guidelines')->nullable();
            $table->text('footnotes_policy')->nullable();
            $table->string('custom_css_path')->nullable();
            $table->json('typography_settings')->nullable();
            $table->string('onix_publisher_code', 64)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'publisher_brand']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('editorial_profiles');
    }
};
