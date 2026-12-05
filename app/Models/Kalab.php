<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id'])]
class Kalab extends Model
{
    protected $table = 'kalab';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function keputusanPersetujuan(): HasMany
    {
        return $this->hasMany(KeputusanPersetujuan::class, 'kalab_id');
    }
}
