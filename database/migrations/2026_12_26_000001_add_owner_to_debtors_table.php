<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::table('debtors')->exists() && !DB::table('users')->where('id', 1)->exists()) {
            throw new RuntimeException('Existing debtors need the legacy owner with user ID 1.');
        }

        Schema::table('debtors', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id');
        });

        DB::table('debtors')->update(['user_id' => 1]);

        Schema::table('debtors', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable(false)->change();
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
            $table->dropUnique('debtors_phone_unique');
            $table->unique(['user_id', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::table('debtors', function (Blueprint $table) {
            $table->dropUnique(['user_id', 'phone']);
            $table->unique('phone');
            $table->dropForeign(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
