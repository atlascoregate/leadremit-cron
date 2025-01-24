<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PlasticManagement extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'bvn',
        'nin',
        'type',
        'brand',
        'linked',
        'account_type',
        'customer_reference',
        'reference',
        'provider',
        'status',
        'bvn_provider_response',
        'nin_provider_response',
        'meta',
    ];


    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo
     */
    public function singlecharge(): BelongsTo
    {
        return $this->belongsTo(SingleCharge::class, "customer_reference", "reference");
    }
}
