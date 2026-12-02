<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class InternalBackupTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sync.enabled' => true, 'sync.api_secret' => 'rahasia-test']);
        $this->dir = storage_path('app/backups');
        File::ensureDirectoryExists($this->dir, 0755, true);
        File::put($this->dir.'/backup-test.sql.gz', 'DUMP-CONTENT');
    }

    protected function tearDown(): void
    {
        @unlink($this->dir.'/backup-test.sql.gz');
        parent::tearDown();
    }

    /** @return array<string, string> */
    private function header(string $payload = ''): array
    {
        $ts = (string) time();

        return [
            'X-Sync-Node' => 'STORE-01',
            'X-Sync-Timestamp' => $ts,
            'X-Sync-Signature' => hash_hmac('sha256', $ts.'.'.$payload, 'rahasia-test'),
        ];
    }

    public function test_latest_backup_bertanda_tangan(): void
    {
        $this->withHeaders($this->header())
            ->getJson('/api/internal/backup/latest')
            ->assertSuccessful()
            ->assertJsonPath('data.filename', 'backup-test.sql.gz')
            ->assertJsonPath('success', true);
    }

    public function test_download_backup_bertanda_tangan(): void
    {
        $this->withHeaders($this->header())
            ->get('/api/internal/backup/download/backup-test.sql.gz')
            ->assertSuccessful();
    }

    public function test_tanpa_tanda_tangan_ditolak(): void
    {
        $this->getJson('/api/internal/backup/latest')->assertStatus(401);
    }
}
