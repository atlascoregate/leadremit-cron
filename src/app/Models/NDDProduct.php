<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NDDProduct extends Model
{
    use HasFactory;

    protected $table = 'ndd_products';

    protected $fillable = ['ndd_biller_id', 'product_id', 'product_name'];

    public function biller(): BelongsTo
    {
        return $this->belongsTo(NDDBiller::class, 'ndd_biller_id',);
    }
}
