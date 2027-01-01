<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->string('status', 10)->nullable()->index();
            // 1..10: half stars, shown as 0.5 to 5 stars.
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('review')->nullable();
            $table->date('started_on')->nullable();
            $table->date('watched_on')->nullable();
            $table->unsignedSmallInteger('current_season')->nullable();
            $table->unsignedSmallInteger('current_episode')->nullable();
            $table->unsignedSmallInteger('favourite_rank')->nullable()->index();
            $table->boolean('is_public')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropIndex(['favourite_rank']);
            $table->dropColumn(['status', 'rating', 'review', 'started_on', 'watched_on', 'current_season', 'current_episode', 'favourite_rank', 'is_public']);
        });
    }
};
