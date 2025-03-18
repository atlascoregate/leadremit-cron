<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mandate extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'start_date',
        'end_date',
        'account_number',
        'account_name',
        'payer_address',
        'payer_name',
        'frequency',
        'frequency_type',
        'email',
        'phone_number',
        'narration',
        'bank_code',
        'amount',
        'subscriber_code',
        'product_id',
        'mandate_code',
        'mandate_file_link',
        'reference',
        'is_submitted',
        'mandate_file_ext',
        'mandate_file_encode_str',
        'ndd_product_id',
        'message'
    ];
}
