<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->tinyInteger('level')->nullable()->after('role');

            $table->foreignId('created_by')
                ->nullable()
                ->after('level')
                ->constrained('users')
                ->nullOnDelete();

            $table->string('avatar')->nullable()->after('created_by');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn(['level', 'created_by', 'avatar']);
        });
    }
};