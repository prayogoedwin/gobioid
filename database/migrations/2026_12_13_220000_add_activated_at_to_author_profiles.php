<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('author_profiles', function (Blueprint $table) {
            $table->timestamp('activated_at')->nullable()->after('account_holder');
        });

        $writerIds = DB::table('channels')->distinct()->pluck('user_id');

        if ($writerIds->isNotEmpty()) {
            DB::table('author_profiles')
                ->whereIn('user_id', $writerIds)
                ->whereNull('activated_at')
                ->update(['activated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::table('author_profiles', function (Blueprint $table) {
            $table->dropColumn('activated_at');
        });
    }
};
