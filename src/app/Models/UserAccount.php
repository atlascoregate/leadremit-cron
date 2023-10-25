<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAccount extends Model
{
    use HasFactory;

    protected $table = 'user_accounts';

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
