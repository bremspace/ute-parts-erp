<?php

namespace App\Modules\Pos\Controllers;

use App\Modules\Pos\Models\ReturnPenjualanItem;
use App\Modules\Pos\Services\ReturLabelService;
use Illuminate\Routing\Controller;

class ReturLabelController extends Controller
{
    public function detail(string $token, ReturLabelService $service)
    {
        $data = $service->detail($token);
        abort_unless($data, 404, 'Label retur tidak ditemukan.');

        return view('modules.pos.retur-label-public', $data);
    }

    public function print(string $token, ReturLabelService $service)
    {
        $data = $service->detail($token);
        abort_unless($data, 404, 'Label retur tidak ditemukan.');

        ReturnPenjualanItem::where('label_token', $token)
            ->first()
            ?->forceFill(['label_printed_at' => now()])
            ->saveQuietly();

        return view('modules.pos.retur-label-print', $data);
    }
}
