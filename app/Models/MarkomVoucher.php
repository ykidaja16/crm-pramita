<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkomVoucher extends Model
{
    protected $table = 'markom_vouchers';

    protected $fillable = ['nama', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
