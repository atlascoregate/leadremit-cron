<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VirtualAccountRefundSetting extends Model
{
    use HasFactory;

    protected $casts = [
        'configuration' => 'json'
    ];

    public const DEFAULT_CONFIGURATION = [
        'name' => 'Default Configuration',
        'time' => 15 // This is the time in min that the transaction should be refunded
    ];

    /**
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
