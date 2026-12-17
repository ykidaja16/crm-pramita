<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MarkomEvaluasiVoucher extends Model
{
    protected $table = 'markom_evaluasi_vouchers';

    protected $fillable = ['evaluasi_id', 'voucher_id', 'nama_voucher', 'jumlah'];

    protected $casts = ['jumlah' => 'integer'];
}
