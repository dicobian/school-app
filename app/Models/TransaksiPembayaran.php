<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransaksiPembayaran extends Model
{
    protected $fillable =
    [
        'student_id',
        // 'fee_type_id',
        'nama_pembayaran',
        // 'kategori_pembayaran',
        'keterangan',
        'metode',
        'tanggal_bayar',
        'nominal'
    ];

    public function students(): BelongsTo
    {
        return $this->belongsTo(ElementaryStudent::class, 'student_id');
    }

    public function allocation(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class, 'payment_id');
    }
    public function bills(): BelongsToMany
    {
        return $this->belongsToMany(Bill::class, 'payment_allocations', 'payment_id', 'bill_id')
                    ->withPivot('nominal')
                    ->withTimeStamps();
    }

    // public function fee_type(): BelongsTo
    // {
    //     return $this->belongsTo(FeeType::class, 'fee_type_id');
    // }

    public static function nextNumber(): string
    {
        $prefix = 'KW/' . now()->format('Y/m') . '/';

        $last = static::where('payment_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('payment_number')
            ->value('payment_number');

        $next = $last ? ((int) substr($last, -4)) + 1 : 1;

        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public const JENIS_PEMBAYARAN = [
        'infaq_bulanan_spp'          => 'infaq_bulanan_spp',//1
        'administrasi_murid_baru'    => 'administrasi_murid_baru',//2
        'administrasi_daftar_ulang'  => 'administrasi_daftar_ulang',//3
        'administrasi_kelas_6'       => 'administrasi_kelas_6',//4
        'buku_paket_1'               => 'buku_paket_1',//5
        'buku_paket_2'               => 'buku_paket_2',//6
        'foto_ijazah'                => 'foto_ijazah',//7
        'akhiru_sanah'               => 'akhiru_sanah',//8
        'pendaftaran_murid_baru'     => 'pendaftaran_murid_baru',//9
        'tunggakan_lain'             => 'tunggakan_lain',//9
    ];
}
