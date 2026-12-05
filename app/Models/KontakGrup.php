<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KontakGrup extends Model
{
    protected $table = 'kontak_grup';

    protected $fillable = [
        'cabang_id',
        'user_id',
        'nama',
    ];

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Rbac\Models\Cabang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
