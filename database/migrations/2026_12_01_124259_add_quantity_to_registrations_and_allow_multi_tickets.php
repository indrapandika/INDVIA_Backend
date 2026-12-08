<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('registrations', 'quantity')) {
            Schema::table('registrations', function (Blueprint $table) {
                $table->unsignedInteger('quantity')->default(1)->after('user_id');
            });
        }

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $uniqueIndexes = DB::select(
                "SHOW INDEX FROM tickets WHERE Column_name = 'registration_id' AND Non_unique = 0 AND Key_name != 'PRIMARY'"
            );

            if (!empty($uniqueIndexes)) {
                $regularIndexes = DB::select(
                    "SHOW INDEX FROM tickets WHERE Column_name = 'registration_id' AND Non_unique = 1"
                );

                if (empty($regularIndexes)) {
                    Schema::table('tickets', function (Blueprint $table) {
                        $table->index('registration_id', 'tickets_registration_id_idx');
                    });
                }

                foreach ($uniqueIndexes as $idx) {
                    DB::statement("ALTER TABLE tickets DROP INDEX `{$idx->Key_name}`");
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('registrations', 'quantity')) {
            Schema::table('registrations', function (Blueprint $table) {
                $table->dropColumn('quantity');
            });
        }
    }
};