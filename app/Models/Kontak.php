<?php

namespace App\Models;

use App\Modules\Rbac\Models\Cabang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kontak extends Model
{
    protected $table = 'kontak';

    protected $fillable = [
        'cabang_id',
        'user_id',
        'nama',
        'telepon',
        'alamat',
        'grup',
        'catatan',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
