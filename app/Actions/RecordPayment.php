<?php

namespace App\Actions;

use App\Models\Bill;
use App\Models\TransaksiPembayaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPayment
{

    /**
     * @param int   $studentId
     * @param array $allocations  [bill_id => nominal yang dibayar]
     * @param array $meta         tanggal_bayar, metode
     */
    public function handle(int $studentId, array $allocations, array $meta): TransaksiPembayaran
    {
        // buang tagihan yang nominalnya 0
        $allocations = array_filter($allocations, fn ($n) => (int) $n > 0);

        if (empty($allocations)) {
            throw ValidationException::withMessages([
                'items' => 'Pilih minimal satu tagihan dan isi nominalnya.',
            ]);
        }

        // DB::transaction = semua langkah di dalam berhasil, atau semuanya dibatalkan
        return DB::transaction(function () use ($studentId, $allocations, $meta) {

            // ambil tagihan yang dipilih, dikunci supaya tidak bentrok dengan admin lain
            $bills = Bill::whereIn('id', array_keys($allocations))
                ->where('student_id', $studentId)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            // 1. buat 1 data pembayaran
            $payment = TransaksiPembayaran::create([
                'student_id'        => $studentId,
                'tanggal_bayar'     => $meta['tanggal_bayar'],
                'nama_pembayaran'   => $meta['nama_pembayaran'],
                'keterangan'        => $meta['keterangan'],
                'metode'            => $meta['metode'] ?? 'cash',
                'nominal'           => array_sum($allocations),
            ]);

            foreach ($allocations as $billId => $nominal) {
                $bill = $bills->get($billId);

                if (! $bill) {
                    throw ValidationException::withMessages(['items' => 'Tagihan tidak valid.']);
                }

                $sisa = $bill->total - $bill->paid_amount;

                if ($nominal > $sisa) {
                    throw ValidationException::withMessages([
                        'items' => "Nominal melebihi sisa tagihan: {$bill->nama_tagihan}.",
                    ]);
                }

                // 2. catat alokasi: pembayaran ini untuk tagihan yang mana
                $payment->allocation()->create([
                    'bill_id' => $bill->id,
                    'nominal' => $nominal,
                ]);

                // 3. update tagihan
                $bill->paid_amount += $nominal;
                $bill->status = $bill->paid_amount >= $bill->total
                    ? 'lunas'
                    : 'terbayar_sebagian';
                $bill->save();
            }

            return $payment;
        });
    }
}
