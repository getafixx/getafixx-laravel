<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('titles', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->unsignedBigInteger('tmdb_id')->nullable();
            $table->string('imdb_id', 20)->nullable();
            $table->string('title');
            $table->string('original_title')->nullable();
            $table->string('slug')->unique();
            $table->unsignedSmallInteger('year')->nullable();
            $table->date('release_date')->nullable();
            $table->text('overview')->nullable();
            $table->json('genres')->nullable();
            $table->unsignedSmallInteger('runtime')->nullable();
            $table->unsignedSmallInteger('number_of_seasons')->nullable();
            $table->unsignedSmallInteger('number_of_episodes')->nullable();
            $table->string('tmdb_poster_path')->nullable();
            $table->string('tmdb_backdrop_path')->nullable();
            $table->string('poster_file')->nullable();
            $table->string('backdrop_file')->nullable();
            $table->timestamp('tmdb_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['type', 'tmdb_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('titles');
    }
};
