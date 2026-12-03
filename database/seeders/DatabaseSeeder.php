<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ElementaryStudent;
use App\Models\FeeType;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Buat User Admin Filament jika belum ada
        User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin Utama',
                'password' => Hash::make('123'),
            ]
        );
        for($i = 1; $i <= 6; $i++){
            Classroom::create([
                'name'      => 'kelas ' . $i,
                'tingkat'   => $i
            ]);
        }

        AcademicYear::create([
            'name' => '2026/2027',
            'status' => 'aktif',
            'tanggal_mulai' => '2026-07-13', // Mulai tahun ajaran baru (biasanya pertengahan Juli)
            'tanggal_selesai' => '2027-06-25' // Berakhir di akhir Juni tahun berikutnya
        ]);

        AcademicYear::create([
            'name' => '2027/2028',
            'status' => 'akan_datang',
            'tanggal_mulai' => '2027-07-12', // Tahun ajaran berikutnya
            'tanggal_selesai' => '2028-06-23'
        ]);
        // 2. Buat 5 Kelas, dan tiap 1 Kelas otomatis berisi 15 Siswa
        // Classroom::factory()
        //     ->count(5)
        //     ->has(ElementaryStudent::factory()->count(15), 'students') // 'students' adalah nama fungsi relasi hasMany di Model Classroom
        //     ->create();

        $fee_types = [
            [
                'code'          => 'infaq_bulanan_spp',
                'name'          => 'Infaq Bulanan SPP',
                'billing_type'  => 'bulanan',
                'nominal'       => 110000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'administrasi_murid_baru',
                'name'          => 'Administrasi Murid Baru',
                'billing_type'  => 'sekali',
                'nominal'       => 250000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'administrasi_daftar_ulang',
                'name'          => 'Administrasi Daftar Ulang',
                'billing_type'  => 'event',
                'nominal'       => 250000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'administrasi_kelas_6',
                'name'          => 'Administrasi Kelas 6',
                'billing_type'  => 'sekali',
                'nominal'       => 250000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'buku_paket',
                'name'          => 'Buku Paket ',
                'billing_type'  => 'event',
                'nominal'       => 600000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'foto_ijazah',
                'name'          => 'Foto Ijazah',
                'billing_type'  => 'sekali',
                'nominal'       => 250000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'akhiru_sanah',
                'name'          => 'Akhiru Sanah',
                'billing_type'  => 'sekali',
                'nominal'       => 250000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'pendaftaran_murid_baru',
                'name'          => 'Pendaftaran Murid Baru',
                'billing_type'  => 'sekali',
                'nominal'       => 250000,
                // 'is_active'     => ''
            ],
            [
                'code'          => 'lain_lain',
                'name'          => 'Lain Lain',
                'billing_type'  => 'event',
                'nominal'       => 0,
                // 'is_active'     => ''
            ],

        ];

        foreach($fee_types as $item){
            FeeType::create($item);
        }

        $test = [ //ini bukan variable konstanta class dan variable berbeda disini
        'infaq_bulanan_spp'          => '110000',//1
        'administrasi_murid_baru'    => '250000',//2
        'administrasi_daftar_ulang'  => '500000',//3
        'administrasi_kelas_6'       => '300000',//4
        'buku_paket_1'               => '200000',//5
        'buku_paket_2'               => '200000',//6
        'foto_ijazah'                => '50000',//7
        'akhiru_sanah'               => '50000',//8
        'pendaftaran_murid_baru'     => '350000',//9
    ];
    }
}
