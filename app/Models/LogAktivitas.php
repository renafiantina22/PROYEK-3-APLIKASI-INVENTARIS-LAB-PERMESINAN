<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['waktu', 'user_label', 'aksi'])]
class LogAktivitas extends Model
{
    protected $table = 'log_aktivitas';

    protected $primaryKey = 'id_log';

    protected function casts(): array
    {
        return [
            'waktu' => 'datetime',
        ];
    }
}
