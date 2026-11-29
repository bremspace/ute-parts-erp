<?php

namespace Tests\Feature;

use App\Jobs\Concerns\RunsInBranchContext;
use App\Modules\Rbac\Models\Cabang;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Tests\TestCase;

class CabangContextProbeJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, RunsInBranchContext, SerializesModels;

    public static ?int $observed = null;

    public function __construct(public ?int $cabangId = null) {}

    public function handle(): void
    {
        self::$observed = currentCabangId();
    }
}

class JobBranchContextTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // phpunit.xml tidak meng-override env container; paksa sync di sini.
        config(['queue.default' => 'sync']);
    }

    public function test_job_mendapat_context_cabang_dari_properti_cabang_id(): void
    {
        $cabang = Cabang::create([
            'nama' => 'Cabang Job Context',
            'kode' => 'CBG-JOB-CTX',
            'is_active' => true,
        ]);

        CabangContextProbeJob::$observed = null;
        Bus::dispatch(new CabangContextProbeJob($cabang->id));

        $this->assertSame($cabang->id, CabangContextProbeJob::$observed);
        // Context harus dibersihkan supaya job berikutnya di worker tidak mewarisi.
        $this->assertNull(currentCabangId());
    }
}
