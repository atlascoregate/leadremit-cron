<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NDDBiller extends Model
{
    use HasFactory;

    protected $table = 'ndd_billers';

    protected $fillable = ['user_id', 'biller_id', 'biller_name'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(NDDProduct::class);
    }
}
