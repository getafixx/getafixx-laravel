<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::table('titles', function (Blueprint $table) {
            $table->unsignedBigInteger('trakt_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');

        Schema::table('titles', function (Blueprint $table) {
            $table->dropColumn('trakt_id');
        });
    }
};
