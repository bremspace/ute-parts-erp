<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function addUuid(string $table): void
    {
        if (! Schema::hasTable($table) || Schema::hasColumn($table, 'sync_uuid')) {
            return;
        }
        Schema::table($table, function (Blueprint $t) use ($table) {
            $t->string('sync_uuid', 36)->nullable();
            $t->unique('sync_uuid', "{$table}_sync_uuid_unique");
        });
    }

    public function up(): void
    {
        $this->addUuid('kontak');
        $this->addUuid('kontak_grup');
    }

    public function down(): void
    {
        foreach (['kontak', 'kontak_grup'] as $table) {
            if (Schema::hasColumn($table, 'sync_uuid')) {
                Schema::table($table, function (Blueprint $t) use ($table) {
                    $t->dropUnique("{$table}_sync_uuid_unique");
                    $t->dropColumn('sync_uuid');
                });
            }
        }
    }
};
