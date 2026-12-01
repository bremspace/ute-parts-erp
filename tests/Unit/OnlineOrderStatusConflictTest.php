<?php

namespace Tests\Unit;

use App\Modules\Sync\Services\OnlineOrderStatusSyncService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class OnlineOrderStatusConflictTest extends TestCase
{
    public static function conflictProvider(): array
    {
        return [
            'kadaluarsa cloud tidak menimpa selesai lokal' => ['selesai', 'kadaluarsa', false],
            'kadaluarsa cloud tidak menimpa diproses lokal' => ['diproses', 'kadaluarsa', false],
            'batal cloud tidak menimpa lunas lokal' => ['lunas', 'batal', false],
            'selesai lokal menimpa kadaluarsa cloud' => ['kadaluarsa', 'selesai', true],
            'diproses lokal menimpa menunggu cloud' => ['menunggu_pembayaran', 'diproses', true],
            'kadaluarsa cloud menimpa menunggu lokal' => ['menunggu_pembayaran', 'kadaluarsa', true],
            'selesai cloud menimpa lunas lokal' => ['lunas', 'selesai', true],
            'status sama diabaikan' => ['selesai', 'selesai', false],
        ];
    }

    #[DataProvider('conflictProvider')]
    public function test_prioritas_status_mencegah_regresi(string $saatIni, string $masuk, bool $diterima): void
    {
        $this->assertSame($diterima, OnlineOrderStatusSyncService::bolehTimpa($saatIni, $masuk));
    }
}
