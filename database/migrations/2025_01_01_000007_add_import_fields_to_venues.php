<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            // null = venue mitra biasa. 'osm' = hasil impor direktori (belum diklaim pemilik, belum bisa dibooking).
            $table->string('source', 20)->nullable()->after('status')->index();
            $table->string('external_id', 40)->nullable()->after('source');
            $table->string('sports_hint', 60)->nullable()->after('external_id'); // contoh: "futsal,badminton"
            $table->unique(['source', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('venues', function (Blueprint $table) {
            $table->dropUnique(['source', 'external_id']);
            $table->dropColumn(['source', 'external_id', 'sports_hint']);
        });
    }
};
