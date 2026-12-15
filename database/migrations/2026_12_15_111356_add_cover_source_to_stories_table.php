<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->string('cover_type', 16)->default('gradient')->after('cover_to');
            $table->string('cover_path')->nullable()->after('cover_type');
            $table->string('cover_url', 2048)->nullable()->after('cover_path');
        });
    }

    public function down(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->dropColumn(['cover_type', 'cover_path', 'cover_url']);
        });
    }
};
