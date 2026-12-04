<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('voucher_campaigns')) {
            Schema::create('voucher_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('kode_prefix', 30)->nullable();
                $table->string('kode_utama', 40)->nullable()->unique();
                $table->string('nama', 150);
                $table->text('deskripsi')->nullable();
                $table->string('mode_kode', 30)->default('single_public')->index(); // single_public | unique_batch
                $table->string('tipe_potongan', 20)->default('nominal'); // nominal | persen
                $table->decimal('nilai_potongan', 12, 2);
                $table->decimal('max_diskon_nominal', 12, 2)->nullable();
                $table->decimal('min_belanja', 12, 2)->default(0);
                $table->unsignedInteger('kuota_total')->nullable();
                $table->unsignedInteger('kuota_terpakai')->default(0);
                $table->unsignedInteger('batas_per_pelanggan')->default(1);
                $table->string('target_audiens', 30)->default('semua'); // semua | member_only | non_member_only | tier_tertentu
                $table->json('target_tier_ids')->nullable();
                $table->boolean('izinkan_reseller_agen')->default(false);
                $table->boolean('bisa_digabung_tier')->default(false);
                $table->boolean('bisa_digabung_partai')->default(false);
                $table->boolean('bisa_digabung_poin')->default(false);
                $table->json('kanal_berlaku');
                $table->json('cabang_ids')->nullable();
                $table->json('kategori_ids')->nullable();
                $table->json('produk_ids')->nullable();
                $table->json('exclude_produk_ids')->nullable();
                $table->boolean('khusus_pelanggan_baru')->default(false);
                $table->string('sumber_kampanye', 50)->nullable()->index();
                $table->timestamp('mulai_at')->nullable();
                $table->timestamp('berakhir_at')->nullable()->index();
                $table->json('hari_berlaku')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->string('status', 30)->default('aktif')->index(); // draft | menunggu_approval | aktif | dijeda | ditolak | kadaluarsa
                $table->boolean('melewati_margin_guard')->default(false);
                $table->foreignId('created_by')->nullable();
                $table->foreignId('cabang_pembuat_id')->nullable()->index();
                $table->foreignId('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->string('catatan_approval')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('voucher_codes')) {
            Schema::create('voucher_codes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('voucher_campaign_id')->constrained('voucher_campaigns')->cascadeOnDelete();
                $table->string('kode', 40)->unique();
                $table->foreignId('assigned_pelanggan_id')->nullable()->index();
                $table->unsignedInteger('max_pakai')->nullable();
                $table->unsignedInteger('terpakai_count')->default(0);
                $table->string('status', 20)->default('aktif')->index(); // aktif | terpakai | nonaktif
                $table->timestamp('diklaim_at')->nullable();
                $table->timestamps();

                $table->index(['voucher_campaign_id', 'status'], 'vc_campaign_status_idx');
            });
        }

        if (! Schema::hasTable('voucher_redemptions')) {
            Schema::create('voucher_redemptions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('voucher_campaign_id')->constrained('voucher_campaigns')->cascadeOnDelete();
                $table->foreignId('voucher_code_id')->constrained('voucher_codes')->cascadeOnDelete();
                $table->string('kode_dipakai', 40);
                $table->string('kanal', 20)->index(); // pos | marketplace | servis
                $table->foreignId('transaksi_id')->nullable()->index();
                $table->foreignId('tiket_servis_id')->nullable()->index();
                $table->foreignId('cabang_id')->nullable()->index();
                $table->foreignId('pelanggan_id')->nullable()->index();
                $table->string('klaim_nama', 120)->nullable();
                $table->string('klaim_telepon', 30)->nullable();
                $table->decimal('subtotal_sebelum_voucher', 14, 2)->default(0);
                $table->decimal('nilai_diskon', 14, 2)->default(0);
                $table->string('status', 20)->default('claimed')->index(); // reserved | claimed | released | dibatalkan
                $table->foreignId('kasir_id')->nullable();
                $table->timestamp('reserved_until')->nullable();
                $table->timestamp('claimed_at')->nullable();
                $table->timestamps();

                $table->index(['voucher_campaign_id', 'pelanggan_id', 'status'], 'vr_campaign_pelanggan_status_idx');
                $table->index(['voucher_campaign_id', 'klaim_telepon', 'status'], 'vr_campaign_tel_status_idx');
            });
        }

        if (Schema::hasTable('transaksi')) {
            Schema::table('transaksi', function (Blueprint $table) {
                if (! Schema::hasColumn('transaksi', 'voucher_campaign_id')) {
                    $table->foreignId('voucher_campaign_id')->nullable()->index();
                }
                if (! Schema::hasColumn('transaksi', 'voucher_code_id')) {
                    $table->foreignId('voucher_code_id')->nullable();
                }
                if (! Schema::hasColumn('transaksi', 'voucher_kode')) {
                    $table->string('voucher_kode', 40)->nullable();
                }
                if (! Schema::hasColumn('transaksi', 'diskon_voucher')) {
                    $table->decimal('diskon_voucher', 14, 2)->default(0);
                }
            });
        }

        if (Schema::hasTable('tiket_servis')) {
            Schema::table('tiket_servis', function (Blueprint $table) {
                if (! Schema::hasColumn('tiket_servis', 'promo_voucher_code_id')) {
                    $table->foreignId('promo_voucher_code_id')->nullable();
                }
                if (! Schema::hasColumn('tiket_servis', 'promo_voucher_kode')) {
                    $table->string('promo_voucher_kode', 40)->nullable();
                }
                if (! Schema::hasColumn('tiket_servis', 'diskon_voucher_promo')) {
                    $table->decimal('diskon_voucher_promo', 14, 2)->default(0);
                }
            });
        }

        if (Schema::hasTable('kampanye_broadcast')) {
            Schema::table('kampanye_broadcast', function (Blueprint $table) {
                if (! Schema::hasColumn('kampanye_broadcast', 'voucher_campaign_id')) {
                    $table->foreignId('voucher_campaign_id')->nullable()->index();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('kampanye_broadcast') && Schema::hasColumn('kampanye_broadcast', 'voucher_campaign_id')) {
            Schema::table('kampanye_broadcast', function (Blueprint $table) {
                $table->dropColumn('voucher_campaign_id');
            });
        }

        if (Schema::hasTable('tiket_servis')) {
            Schema::table('tiket_servis', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('tiket_servis', 'promo_voucher_code_id') ? 'promo_voucher_code_id' : null,
                    Schema::hasColumn('tiket_servis', 'promo_voucher_kode') ? 'promo_voucher_kode' : null,
                    Schema::hasColumn('tiket_servis', 'diskon_voucher_promo') ? 'diskon_voucher_promo' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('transaksi')) {
            Schema::table('transaksi', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('transaksi', 'voucher_campaign_id') ? 'voucher_campaign_id' : null,
                    Schema::hasColumn('transaksi', 'voucher_code_id') ? 'voucher_code_id' : null,
                    Schema::hasColumn('transaksi', 'voucher_kode') ? 'voucher_kode' : null,
                    Schema::hasColumn('transaksi', 'diskon_voucher') ? 'diskon_voucher' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        Schema::dropIfExists('voucher_redemptions');
        Schema::dropIfExists('voucher_codes');
        Schema::dropIfExists('voucher_campaigns');
    }
};
