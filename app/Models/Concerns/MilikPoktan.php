<?php

namespace App\Models\Concerns;

use App\Models\Poktan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * Dipakai oleh model yang tabelnya punya kolom poktan_id.
 * Data baru otomatis dicatat sebagai milik poktan pengguna yang sedang login.
 */
trait MilikPoktan
{
    public static function bootMilikPoktan(): void
    {
        static::creating(function (Model $model) {
            $model->poktan_id ??= Auth::user()?->poktan_id;
        });
    }

    /**
     * @return BelongsTo<Poktan, $this>
     */
    public function poktan(): BelongsTo
    {
        return $this->belongsTo(Poktan::class);
    }
}