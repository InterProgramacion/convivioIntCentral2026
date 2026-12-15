<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('photo_tags', function (Blueprint $table) {
            $table->id();
            // Coincide con photos.tag (string 20).
            $table->string('slug', 20)->unique();
            $table->string('name', 30);
            $table->string('emoji', 16)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Las etiquetas que antes estaban fijas en el código, para no perder las de fotos existentes.
        $now = now();

        DB::table('photo_tags')->insert([
            ['slug' => 'brindis', 'name' => 'Brindis', 'emoji' => '🥂', 'sort_order' => 1, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'equipo', 'name' => 'Equipo', 'emoji' => '🎄', 'sort_order' => 2, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'mejor_outfit', 'name' => 'MejorOutfit', 'emoji' => '✨', 'sort_order' => 3, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['slug' => 'en_la_pista', 'name' => 'EnLaPista', 'emoji' => '💃', 'sort_order' => 4, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('photo_tags');
    }
};
