<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photos', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('disk', 20);
            $table->string('path');
            $table->string('thumb_path');
            $table->string('mime', 50);
            $table->unsignedInteger('size')->nullable();
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('uploader_name', 60)->nullable();
            $table->string('caption', 140)->nullable();
            $table->string('tag', 20)->nullable()->index();
            $table->unsignedInteger('reactions_tree')->default(0);
            $table->unsignedInteger('reactions_toast')->default(0);
            $table->unsignedInteger('reactions_heart')->default(0);
            $table->unsignedInteger('reactions_laugh')->default(0);
            $table->string('status', 20)->index();
            $table->string('ip_hash', 64)->nullable()->index();
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('photos');
    }
};
