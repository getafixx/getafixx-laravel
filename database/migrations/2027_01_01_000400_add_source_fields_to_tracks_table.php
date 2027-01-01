<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracks', function (Blueprint $table) {
            // like: a track the owner liked (Zapier webhook); upload: the owner's own mix (RSS feed).
            $table->string('source', 10)->default('like')->index();
            $table->string('soundcloud_id', 100)->nullable()->unique();
            $table->text('description')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();
            $table->boolean('is_hidden')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->string('artwork_url', 2048)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('tracks', function (Blueprint $table) {
            $table->dropIndex(['source']);
            $table->dropUnique(['soundcloud_id']);
            $table->dropColumn(['source', 'soundcloud_id', 'description', 'duration_seconds', 'is_hidden', 'is_pinned']);
        });
    }
};
