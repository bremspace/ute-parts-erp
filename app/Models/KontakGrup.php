<?php

namespace App\Models;

use App\Modules\Rbac\Models\Cabang;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
        return $this->belongsTo(Cabang::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function kontak(): HasMany
    {
        return $this->hasMany(Kontak::class, 'grup', 'nama');
    }
}
