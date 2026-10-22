<?php

namespace App\Filament\Resources\Bills\Pages;

use App\Exports\BillsExport;
use App\Exports\FormatTagihan;
use App\Filament\Resources\Bills\BillResource;
use App\Imports\BillsImport;
use App\Models\Bill;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Forms\Components\Select;
use App\Models\FeeType;
use App\Models\AcademicYear;
use Filament\Forms\Components\TextInput;
use App\Models\Classroom;
use App\Actions\GenerateMonthlyBills;
use App\Actions\GenerateBills;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\RawJs;

class ListBills extends ListRecords
{
    protected static string $resource = BillResource::class;

    protected function getHeaderActions(): array
    {
       return [
            CreateAction::make()
                ->label('Tambah Tagihan Baru'), // Mengubah teks tombol "New bill"
            Action::make('exportExcel')
                ->label('Export Data')
                ->icon('heroicon-o-document-arrow-down')
                ->color('info')
                ->action(fn () => Excel::download( new BillsExport(), 'data-keuangan-yayasan' . now()->format('Y-m-d') . '.xlsx')),
            Action::make('exportFormat')
                ->label('Format Pengisian Excel')
                ->icon('heroicon-o-document-text')
                ->color('danger')
                ->action(fn () => Excel::download(new FormatTagihan(), 'format-input-tagihan' . now()->format('Y-m-d') . '.xlsx')),
            Action::make('importExcel')
                ->label('Import Data')
                ->icon('heroicon-o-document-arrow-up')
                ->color('success')
                ->form([
                    FileUpload::make('attachment')
                    ->label('Pilih File Excel (.xlsx / .csv')
                    ->disk('public')
                    ->directory('imports')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/vnd.ms-excel',
                        'text/csv',
                    ])
                    ->required()
                ])
                ->action(function (array $data): void {
                    $filePath = storage_path('app/public/' . $data['attachment']);
                    Excel::import(new BillsImport, $filePath);
                    Notification::make()
                        ->title('Import Berhasil')
                        ->body('Data berhasil di-import')
                        ->success()
                        ->send();
                }),
                Action::make('generateSpp')
                ->label('Buat Tagihan Masal')
                ->icon('heroicon-o-document-plus')
                ->modalSubmitActionLabel('Generate')
                ->schema([
                    Select::make('classroom_id')
                        ->label('Kelas (kosongkan = semua kelas)')
                        ->options(fn () => Classroom::orderBy('name')->pluck('name', 'id'))
                        ->placeholder('Semua kelas')
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('fee_type_id', null)),

                    Select::make('fee_type_id')
                        ->label('Jenis biaya')
                        // ->options(fn () => FeeType::pluck('name', 'id'))
                        ->options(function(Get $get){
                            $classroom_id = $get('classroom_id');
                            $query = FeeType::query();
                            $tagihan_ekslusif =  [
                                'foto_ijazah',
                                'administrasi_kelas_6',
                                'administrasi_murid_baru'
                                ];

                            if(empty($classroom_id)){
                                $query->whereNotIn('code', $tagihan_ekslusif);
                            }
                            if($classroom_id){
                                if($classroom_id != 1) {
                                    $query->where('code', '!=', 'administrasi_murid_baru');
                                }
                                if($classroom_id != 6) {
                                    $query->where('code', '!=', ['foto_ijazah', 'administrasi_kelas_6']);
                                }
                            }
                            return $query->pluck('name', 'id');
                        })
                        ->required()
                        ->live()
                        ->afterStateUpdated(function(Set $set, ?string $state){
                            $nominal = FeeType::where('id', $state)->value('nominal') ?? null;
                            if  ($nominal != null){
                                $set('nominal', $nominal);
                            }
                        }),

                    Select::make('academic_year_id')
                        ->label('Tahun ajaran')
                        ->options(fn () => AcademicYear::pluck('name', 'id'))
                        ->required(),

                    Select::make('bulan')
                        ->label('Bulan (boleh lebih dari satu)')
                        ->options(Bill::BULAN)
                        ->multiple()
                        ->required(
                            function(Get $get){
                                 $selectedId = $get('fee_type_id');
                            if (! $selectedId) return false;

                            // Ambil semua pilihan (ID => Nama) TANPA query ulang,
                            // karena ini hanya mengambil array yang sudah disiapkan
                            $daftarPilihan = FeeType::pluck('name', 'id');

                            // Cari namanya berdasarkan ID yang dipilih
                            $nama = $daftarPilihan[$selectedId] ?? '';

                            // Jika namanya mengandung kata "spp", tampilkan
                            return str_contains(strtolower($nama), 'spp');
                            }
                        )
                        ->visible(function(Get $get){
                            $selectedId = $get('fee_type_id');
                            if (! $selectedId) return false;
                            $daftarPilihan = FeeType::pluck('name', 'id');

                            $nama = $daftarPilihan[$selectedId] ?? '';

                            return str_contains(strtolower($nama), 'spp');
                                            }),

                    TextInput::make('nominal')
                        ->numeric()
                        ->prefix('Rp')
                        ->mask(RawJs::make('$money($input, \'.\', \',\', 0)'))
                        ->stripCharacters(',')
                        ->live()
                        ->required(),


                ])
                ->action(function (array $data) {
                    $bill_code = FeeType::find($data['fee_type_id'])->code;

                    if($bill_code != 'infaq_bulanan_spp'){
                        $hasil = app(GenerateBills::class)->handle(
                        (int) $data['academic_year_id'],
                        (int) $data['fee_type_id'],
                        (int) $data['nominal'],
                        $data['classroom_id'] ?? null,
                    );
                    Notification::make()
                        ->title("{$hasil['created']} tagihan dibuat, {$hasil['skipped']} dilewati (sudah ada)")
                        ->success()
                        ->send();
                    } else {
                        $hasil = app(GenerateMonthlyBills::class)->handle(
                        (int) $data['academic_year_id'],
                        (int) $data['fee_type_id'],
                        $data['bulan'],
                        (int) $data['nominal'],
                        $data['classroom_id'] ?? null,
                    );
                    Notification::make()
                        ->title("{$hasil['created']} tagihan dibuat, {$hasil['skipped']} dilewati (sudah ada)")
                        ->success()
                        ->send();
                    }



                }),
        ];
    }
}
