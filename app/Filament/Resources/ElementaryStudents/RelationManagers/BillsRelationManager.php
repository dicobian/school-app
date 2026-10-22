<?php

namespace App\Filament\Resources\ElementaryStudents\RelationManagers;


use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Filament\Actions;
use Filament\Schemas\Schema;
use Filament\Actions\Action;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use App\Models\Bill;
use App\Models\AcademicYear;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\Summarizers\Sum;
use App\Models\FeeType;
use Filament\Actions\CreateAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Filament\Forms\Components\Hidden;
use Illuminate\Support\Facades\DB;



class BillsRelationManager extends RelationManager
{
    protected static string $relationship = 'bills';

    // protected static ?string $relatedResource = BillResource::class;
    //kalau mau pop up hapus baris ini

    public function isReadOnly(): bool
    {
        return false;
    }
    private const DUE_DAY = 10; // jatuh tempo tanggal 10 tiap bulan

    private const BULAN_KE_ANGKA = [
        'januari' => 1, 'februari' => 2, 'maret' => 3, 'april' => 4,
        'mei' => 5, 'juni' => 6, 'juli' => 7, 'agustus' => 8,
        'september' => 9, 'oktober' => 10, 'november' => 11, 'desember' => 12,
    ];


    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([

            Select::make('fee_type_id')
                    ->options(function(){
                        return FeeType::get()->pluck('name', 'id');
                    })
                    ->live()
                    ->afterStateUpdated(function(Set $set, ?string $state){ //tanda tanya sebelum parameter artinya paramter tersebut boleh null
                        $nominal = FeeType::where('id', $state)->value('nominal') ?? null;
                        if ($nominal!== null){
                            $set('nominal', $nominal);
                        }
                    })
                    ->label('jenis tagihan')
                    ->required(),
                Select::make('bulan')
                    ->label('Bulan')
                    ->options(Bill::BULAN)
                    ->visible(fn (Get $get) => $this->isSpp((int) $get('fee_type_id')))
                    ->required(fn (Get $get) => $this->isSpp((int) $get('fee_type_id')))
                    ->dehydrated(false)               // field bantu, bukan kolom tabel
                    ->live()
                    ->afterStateHydrated(function (Select $component,Set $set, ?Model $record) {
                        // saat Edit: isi bulan dari period_key (mis. 2026-07 → juli)

                        if ($record?->period_key && preg_match('/^\d{4}-(\d{2})$/', $record->period_key, $m)) {
                            $component->state(array_keys(Bill::BULAN)[(int) $m[1] - 1]);
                        }
                    })
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        // $set('nama_tagihan', 'cek satuh duah tigah empat');
                        $tahun = Carbon::now()->year;
                        $bulan_duedate = self::BULAN_KE_ANGKA[$get('bulan')];
                        $tanggal = 10;
                        $set('due_date', Carbon::create($tahun, $bulan_duedate, $tanggal)->toDateString());
                        return $this->syncSppFields($get, $set);
                    }),
                TextInput::make('nama_tagihan')
                    ->label('Nama Tagihan')
                    // ->required()
                    ->hidden(function (Get $get){
                        return $this->isSpp((int) $get('fee_type_id'));
                    })
                    ->live()
                    ->dehydratedWhenHidden(),
                DatePicker::make('due_date')
                    ->label('Jatuh Tempo')
                    ->live(),
                Select::make('tahun_ajaran')
                    ->label('Tahun Ajaran')
                    ->options(function () {
                        return AcademicYear::pluck('name', 'name');
                    })
                    ->afterStateUpdated(function (Get $get, Set $set) {
                        return $this->syncSppFields($get, $set);
                    }),
                TextInput::make('nominal')
                    ->required()
                    ->numeric()
                    ->mask(RawJs::make('$money($input, \'.\', \',\', 0)')) // fungsi menambahkan tanda pemisah ribuan untuk memudahkan
                    ->stripCharacters(',') // menghapus karakter pemisah yang ditambahkan sebelumnya agar terkirim 1000000 bukan 1.000.000
                    ->prefix('Rp')
                    ->live()
                    ->afterStateUpdated(function(Set $set,Get $get, ?string $state){
                        $bersihkan = function($value){
                            return (int) preg_replace('/[^0-9\-]/', '', (string) $value);
                        };
                        $nominal = $bersihkan($state);
                        $diskon = $bersihkan($get('diskon'));
                        $total = $nominal - $diskon;
                        $set('total', $total);
                    }), //prefix tulisan pojok kiri di kolom
                TextInput::make('diskon')
                    ->label('Potongan Harga')
                    ->placeholder('0')
                    ->numeric()
                    ->mask(RawJs::make('$money($input, \'.\', \',\', 0)')) // fungsi menambahkan tanda pemisah ribuan untuk memudahkan
                    ->stripCharacters(',') // menghapus karakter pemisah yang ditambahkan sebelumnya agar terkirim 1000000 bukan 1.000.000
                    ->prefix('Rp')
                    ->live()
                    ->afterStateUpdated(function(Set $set,Get $get, ?string $state){
                        $bersihkan = function($value){
                            return (int) preg_replace('/[^0-9\-]/', '', (string) $value);
                        };
                        $nominal = $bersihkan($get('nominal'));
                        $diskon = $bersihkan($state);
                        $total = $nominal - $diskon;
                        $set('total', $total);
                    }), //prefix tulisan pojok kiri di kolom,
                TextInput::make('total')
                    ->disabled()
                    ->numeric()
                    ->mask(RawJs::make('$money($input, \'.\', \',\', 0)')) // fungsi menambahkan tanda pemisah ribuan untuk memudahkan
                    ->stripCharacters(',') // menghapus karakter pemisah yang ditambahkan sebelumnya agar terkirim 1000000 bukan 1.000.000
                    ->prefix('Rp'),
                Hidden::make('period_key')->default('once'),

            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_tagihan')
            ->description(function () {
                $student = $this->getOwnerRecord();
                $total = $student->sisa_tagihan; //acceessor dipanggil tanpa tanda kurung, sementara method tetap pakai tanda kurung

                return new \Illuminate\Support\HtmlString(

                    '<div class="text-lg font-bold text-danger-600">'
                    . 'Tunggakan: Rp ' . number_format($total, 0, ',', '.')
                    . '</div>'
                );
            })
            ->columns([
                // TextColumn::make('created_at')
                //     ->label('Tanggal input'),
                TextColumn::make('nama_tagihan')
                    ->formatStateUsing(fn (?string $state) => $state ? str_replace('_', ' ', $state) : $state)
                    ->label('Jenis Tagihan'),
                TextColumn::make('tahun_ajaran')
                    ->label('Tahun Ajaran')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable(),
                TextColumn::make('paid_amount')
                    ->label('Terbayar')
                    ->money('IDR'),
                TextColumn::make('status')
                    ->label('Status Pembayaran')
                ])
                ->headerActions([
                CreateAction::make()
                    ->label('Tambah Tagihan')
                    ->using(function (array $data, RelationManager $livewire) {
                        dd($data);
                       return DB::transaction(function () use ($data, $livewire) {

                       });
                    }),

                Action::make('pdf')
                    ->label('Cetak PDF')
                    ->icon('heroicon-o-printer')
                    ->color('success')
                    ->url(fn ($livewire) => route('bills.pdf', ['student' => $livewire->getOwnerRecord()->id]))
                    ->openUrlInNewTab() // Opsional: Buka di tab baru
                    // ->action(function (){
                    //     $pdf = Pdf::loadView('pdf.print');
                    //     return response()->streamDownload(
                    //         fn () => print($pdf->output()),
                    //         "Tagihan-test.pdf"
                    //     );
                    // })

            ])
            ->recordActions([
                Actions\EditAction::make()->modalHeading('Edit Tagihan'),
                Actions\DeleteAction::make(),
            ]);
    }
//===================================
//FUNGSI TAMBAHAN
//===================================
    protected function isSpp(?int $feeTypeId): bool
    {
        if (! $feeTypeId) {
            return false;
        }

        $name = strtolower((string) FeeType::whereKey($feeTypeId)->value('name'));

        return str_contains($name, 'spp') || str_contains($name, 'infaq bulanan');
    }

    /** Tanggal jatuh tempo dari bulan + tahun ajaran. Juli-Des ikut tahun mulai, Jan-Jun ikut tahun selesai. */
    protected function dueDateFor(?string $bulanKey, ?string $tahunAjaran): ?Carbon
    {
        if (! $bulanKey || ! $tahunAjaran) {
            return null;
        }

        $ay = AcademicYear::where('name', $tahunAjaran)->first();
        if (! $ay) {
            return null;
        }

        $angka = array_search($bulanKey, array_keys(Bill::BULAN)) + 1;   // januari = 1
        $mulai = Carbon::parse($ay->tanggal_mulai);
        $tahun = $angka >= $mulai->month ? $mulai->year : Carbon::parse($ay->tanggal_selesai)->year;

        return Carbon::create($tahun, $angka, 10);
    }

    /** Isi nama_tagihan, period_key, due_date otomatis untuk SPP. */
    protected function syncSppFields(Get $get, Set $set): void
    {
        if (! $this->isSpp((int) $get('fee_type_id'))) {
            return;
        }

        $bulan = $get('bulan');
        $due   = $this->dueDateFor($bulan, $get('tahun_ajaran'));

        if (! $due) {
            $set('nama_tagihan', null);
            $set('due_date', null);
            return;
        }

        $set('nama_tagihan', 'SPP Bulan ' . Bill::BULAN[$bulan] . ' ' . $due->year);
        $set('period_key', $due->format('Y-m'));
        $set('due_date', $due->toDateString());
    }

}
