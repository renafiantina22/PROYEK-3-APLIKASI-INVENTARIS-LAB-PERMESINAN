<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['kode', 'nama', 'deskripsi'])]
class PeranPengguna extends Model
{
    protected $table = 'peran_pengguna';

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'peran_id');
    }
}
