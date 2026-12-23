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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'client'])
                ->default('client')
                ->after('password');
            $table->enum('client_type', ['author_simple', 'publisher'])
                ->nullable()
                ->after('role');
            $table->string('organization_name')
                ->nullable()
                ->after('client_type');
            $table->char('country_code', 2)
                ->nullable()
                ->after('organization_name');

            $table->index(['role', 'client_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'client_type']);
            $table->dropColumn([
                'role',
                'client_type',
                'organization_name',
                'country_code',
            ]);
        });
    }
};
