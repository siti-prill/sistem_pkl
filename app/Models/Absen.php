<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Absen extends Model
{
    protected $fillable = [
        'penempatan_id',
        'tanggal',
        'status',
        'keterangan',
        'dokumentasi',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    public function penempatan()
    {
        return $this->belongsTo(PenempatanPkl::class, 'penempatan_id');
    }
}
