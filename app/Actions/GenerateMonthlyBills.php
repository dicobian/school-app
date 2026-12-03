<?php

namespace App\Actions;

use App\Models\AcademicYear;
use App\Models\Bill;
use App\Models\ElementaryStudent;
use App\Models\FeeType;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GenerateMonthlyBills
{
    
    private const DUE_DAY = 10; // jatuh tempo tanggal 10 tiap bulan

    private const BULAN_KE_ANGKA = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
        'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
        'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];

    /**
     * @param array $bulanList  mis. ['juli', 'agustus']
     * @return array{created:int, skipped:int}
     */
    public function handle(
        int $academicYearId,
        int $feeTypeId,
        array $bulanList,
        int $nominal,
        ?int $classroomId = null,
    ): array {
        $year    = AcademicYear::findOrFail($academicYearId);
        $feeType = FeeType::findOrFail($feeTypeId);

        // siswa yang akan ditagih (sesuaikan nilai status dengan datamu)
        $studentIds = ElementaryStudent::query()
            ->where('status', 'aktif')
            ->when($classroomId, fn ($q) => $q->where('classroom_id', $classroomId))
            ->pluck('id');

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use (
            $year, $feeType, $bulanList, $nominal, $studentIds, &$created, &$skipped
        ) {
            foreach ($bulanList as $bulan ) {
                // siswa yang SUDAH punya tagihan bulan ini → dilewati
                $bulanAngka = self::BULAN_KE_ANGKA[$bulan];
                $sudahAda = Bill::where('fee_type_id', $feeType->id)
                    ->where('tahun_ajaran', $year->name)
                    ->where('period_key', $year->name . '-' . $bulanAngka)
                    ->whereIn('student_id', $studentIds)
                    ->pluck('student_id');

                $belumAda = $studentIds->diff($sudahAda);

                $skipped += $sudahAda->count();

                $dueDate = $this->dueDate($year, $bulan);
                $label   = 'SPP ' . ucfirst($bulan) . ' ' . $dueDate->year;
                $now     = now();

                $rows = $belumAda->map(fn ($studentId) => [
                    'student_id'   => $studentId,
                    'fee_type_id'  => $feeType->id,
                    'nama_tagihan' => $label,
                    'tahun_ajaran' => $year->name,
                    'period_key'   => $year->name . '-' . $bulanAngka,
                    'nominal'      => $nominal,
                    'paid_amount'  => 0,
                    'status'       => 'belum_lunas',
                    'due_date'     => $dueDate->toDateString(),
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ])->values()->all();

                foreach (array_chunk($rows, 200) as $chunk) {
                    Bill::insert($chunk);
                }

                $created += count($rows);
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    /** Juli-Desember jatuh di tahun mulai, Januari-Juni di tahun selesai (ikut tanggal tahun ajaran). */
    private function dueDate(AcademicYear $year, string $bulan): Carbon
    {
        $angka = self::BULAN_KE_ANGKA[$bulan];
        $mulai = Carbon::parse($year->tanggal_mulai);
        $akhir = Carbon::parse($year->tanggal_selesai);

        $tahun = $angka >= $mulai->month ? $mulai->year : $akhir->year;

        return Carbon::create($tahun, $angka, self::DUE_DAY);
    }
}
