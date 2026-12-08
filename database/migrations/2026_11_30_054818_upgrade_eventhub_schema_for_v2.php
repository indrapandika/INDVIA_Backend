<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom slug, description, price, dan images (JSON) pada tabel events
        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'slug')) {
                $table->string('slug', 150)->nullable()->after('title');
            }
            if (!Schema::hasColumn('events', 'description')) {
                $table->text('description')->nullable()->after('slug');
            }
            if (!Schema::hasColumn('events', 'price')) {
                $table->unsignedBigInteger('price')->default(0)->after('description');
            }
            if (!Schema::hasColumn('events', 'images')) {
                $table->json('images')->nullable()->after('price');
            }
        });

        // 2. Migrasi data lama: buat slug unik & pindahkan poster lama ke array JSON images
        $existingEvents = DB::table('events')->get();
        $usedSlugs = [];

        foreach ($existingEvents as $ev) {
            $baseSlug = Str::slug($ev->title ?: 'event-' . $ev->event_id);
            $slug = $baseSlug;
            $counter = 2;

            while (in_array($slug, $usedSlugs, true)) {
                $slug = $baseSlug . '-' . $counter;
                $counter++;
            }
            $usedSlugs[] = $slug;

            $images = null;
            if (property_exists($ev, 'poster') && !empty($ev->poster)) {
                $images = json_encode([$ev->poster]);
            }

            DB::table('events')
                ->where('event_id', $ev->event_id)
                ->update([
                    'slug' => $slug,
                    'images' => $images,
                ]);
        }

        // 3. Kunci slug menjadi NOT NULL + UNIQUE, lalu hapus kolom poster lama
        Schema::table('events', function (Blueprint $table) {
            $table->string('slug', 150)->nullable(false)->change();
            $table->unique('slug');

            if (Schema::hasColumn('events', 'poster')) {
                $table->dropColumn('poster');
            }
        });

        // 4. Buat tabel event_presales (untuk tier Presale 1, 2, dst. kategori Musik)
        Schema::create('event_presales', function (Blueprint $table) {
            $table->id('presale_id');
            $table->foreignId('event_id');
            $table->string('name', 100);
            $table->unsignedBigInteger('price');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('quota')->nullable();
            $table->timestamps();

            $table->foreign('event_id')
                ->references('event_id')
                ->on('events')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });

        // 5. Buat tabel pivot event_checkers (penugasan checker ke event tertentu)
        Schema::create('event_checkers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id');
            $table->foreignId('user_id');
            $table->timestamps();

            $table->unique(['event_id', 'user_id']);
            $table->foreign('event_id')
                ->references('event_id')
                ->on('events')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('user_id')
                ->references('user_id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        DB::table('roles')->where('role_id', 4)->delete();
        Schema::dropIfExists('event_checkers');
        Schema::dropIfExists('event_presales');

        Schema::table('events', function (Blueprint $table) {
            if (!Schema::hasColumn('events', 'poster')) {
                $table->string('poster')->nullable()->after('title');
            }
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'description', 'price', 'images']);
        });
    }
};