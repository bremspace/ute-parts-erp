<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kontak_grup', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cabang_id')->nullable()->constrained('cabang')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nama', 100);
            $table->timestamps();

            $table->unique(['cabang_id', 'nama']);
        });

        // Grup yang sudah dipakai kontak lama otomatis jadi master grup.
        $existing = DB::table('kontak')
            ->whereNotNull('grup')->where('grup', '!=', '')
            ->select('cabang_id', 'grup')
            ->groupBy('cabang_id', 'grup')
            ->get();
        foreach ($existing as $row) {
            DB::table('kontak_grup')->insertOrIgnore([
                'cabang_id' => $row->cabang_id,
                'nama' => $row->grup,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kontak_grup');
    }
};
