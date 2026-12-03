<?php

namespace App\Filament\Resources\ElementaryStudents\RelationManagers;

use App\Filament\Resources\TransaksiPembayarans\TransaksiPembayaranResource;
use App\Models\TransaksiPembayaran;
use Filament\Actions\AssociateAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\DissociateBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\RawJs;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Forms\Components\Hidden;
use App\Models\ElementaryStudent;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use App\Models\Bill;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Actions\ViewAction;

class PembayaranRelationManager extends RelationManager
{
    protected static string $relationship = 'pembayaran';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        $studentId = $this->getOwnerRecord()->getKey();
        return $schema
            ->components([

            $studentId
            ? Hidden::make('student_id')->default($studentId)
            : Select::make('student_id')
                ->label('Siswa')
                ->options(function(Get $get) {
                    $kelas_id = $get('classroom_id');
                    if (! $kelas_id) {
                        return [];
                    }
                    return ElementaryStudent::where('classroom_id', $kelas_id)
                        ->pluck('nama', 'id');
                })
                ->searchable()
                ->live()
                ->afterStateUpdated(fn ($state, Set $set) => $set('items', static::outstandingItems((int) $state))),
            TextInput::make('nama_pembayaran')
                ->label('Keterangan')
                ->required(),
            // TextInput::make('keterangan')
            //     ->label('Keterangan'),

            DatePicker::make('tanggal_bayar')->default(today())->required(),

            // TextInput::make('reference_no')->label('No. referensi')->maxLength(100),

            Repeater::make('items')
                ->label('Tagihan belum lunas')
                ->default($studentId ? static::outstandingItems($studentId) : [])
                ->addable(false)->deletable(false)->reorderable(false)
                // ->columns(12)
                // ->columnSpanFull()
                ->schema([
                    Hidden::make('bill_id'),
                    Toggle::make('pilih')->label('Bayar')->live()
                        ->afterStateUpdated(fn ($state, Get $get, Set $set) =>
                            $set('bayar', $state ? $get('sisa') : 0)),
                    TextInput::make('label')->label('Tagihan')->disabled()->dehydrated(false),
                    Grid::make(2)
                        ->schema([
                            TextInput::make('sisa')->disabled()->dehydrated(false)->prefix('Rp'),
                            TextInput::make('bayar')->label('Nominal bayar')
                                ->mask(RawJs::make('$money($input, \'.\', \',\', 0)')) // fungsi menambahkan tanda pemisah ribuan untuk memudahkan
                                ->stripCharacters(',')
                                ->numeric()->minValue(0)->prefix('Rp')
                                ->maxValue(fn (Get $get) => (int) $get('sisa'))
                                ->live(onBlur: true),
                        ])
                    ]),
           TextEntry::make('total')
                ->label('Total pembayaran')
                // ->state(fn (Get $get) => 'Rp ' . number_format(
                //     collect($get('items') ?? [])->where('pilih', true)->sum('bayar'),
                //     0, ',', '.'
                // )),
                ->state(function(Get $get){
                    $total = collect($get('items') ?? [])
                        ->where('pilih', true)
                        ->sum(fn ($item) => (int) preg_replace('/[^\d]/', '', (string) ($item['bayar'] ?? 0)));
                        return "Rp. " . number_format($total, 0, ',', '.');
                }),

            ]);
    }


    public static function outstandingItems(int $studentId): array
    {
        if (! $studentId) {
            return [];
        }

        return Bill::where('student_id', $studentId)
            ->whereIn('status', ['belum_lunas', 'terbayar_sebagian'])
            ->whereDate('due_date', '<', now()->toDateString())
            ->orderBy('due_date')->orderBy('id')
            ->get()
            ->map(fn ($b) => [
                'bill_id' => $b->id,
                'label'   => $b->nama_tagihan,
                'sisa'    => $b->total - $b->paid_amount,
                'pilih'   => false,
                'bayar'   => 0,
            ])->all();
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
        ->components([
            TextEntry::make('nama_pembayaran')->label('Nama Pembayaran'),
            TextEntry::make('tanggal_bayar')->date(),
            TextEntry::make('nominal')->money('IDR'),
            TextEntry::make('keterangan')->placeholder('-'),

            // ✅ Menampilkan daftar tagihan yang dibayar (dari tabel pivot)
            RepeatableEntry::make('bills')
                ->label('Rincian Tagihan yang Dibayar')
                ->schema([
                    TextEntry::make('nama_tagihan')->label('Tagihan'),
                    TextEntry::make('pivot.nominal')->label('Nominal Dibayar')->money('IDR'),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
        // return $schema
        //     ->components([
        //         TextEntry::make('kategori_pembayaran'),
        //         TextEntry::make('nama_pembayaran'),
        //         TextEntry::make('tanggal_bayar')
        //             ->date(),
        //         TextEntry::make('nominal')
        //             ->numeric(),
        //         TextEntry::make('created_at')
        //             ->dateTime()
        //             ->placeholder('-'),
        //         TextEntry::make('updated_at')
        //             ->dateTime()
        //             ->placeholder('-'),
        //     ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nama_pembayaran')
            ->recordTitleAttribute('nama_pembayaran')
            ->columns([
                TextColumn::make('kategori_pembayaran')
                    ->searchable(),
                TextColumn::make('nama_pembayaran')
                    ->searchable(),
                TextColumn::make('tanggal_bayar')
                    ->date()
                    ->sortable(),
                TextColumn::make('nominal')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                ->label('Tambah Pembayaran')
                ->using(function (array $data, RelationManager $livewire): Model {
                    $items = collect($data['items'] ?? [])
                        ->where('pilih', true)
                        ->map(fn ($i) => [
                            'bill_id' => $i['bill_id'],
                            'bayar'   => (int) preg_replace('/[^\d]/', '', (string) ($i['bayar'] ?? 0)),
                        ])
                        ->filter(fn ($i) => $i['bayar'] > 0);

                        if ($items->isEmpty()) {
                            throw ValidationException::withMessages([
                                'data.items' => 'Pilih minimal satu tagihan dan isi nominal nya.',
                            ]);
                        }

                        return DB::transaction(function () use ($data, $items, $livewire) {
                            $transaksi = $livewire->getRelationship()->create([
                                'nama_pembayaran' => $data['nama_pembayaran'],
                                'keterangan'      => $data['keterangan'] ?? null,
                                'tanggal_bayar'   => $data['tanggal_bayar'],
                                'nominal'         => $items->sum('bayar'),
                            ]);

                            foreach($items as $item) {
                                 $transaksi->bills()->attach($item['bill_id'], [
                                    'nominal' => $item['bayar']
                                ]);
                                $bill = Bill::lockForUpdate()->findOrFail($item['bill_id']);
                                $bayar = min($item['bayar'], $bill->total - $bill->paid_amount);
                                $bill->paid_amount += $bayar;
                                $bill->status = $bill->paid_amount >= $bill->total ? 'lunas' : 'terbayar_sebagian';
                                $bill->save();
                            }
                            return $transaksi;
                        });
                }),
            ])
            ->recordActions([
                // EditAction::make(),
                ViewAction::make()
                    ->label('Lihat Detail')
                    ->modalHeading('Detail Riwayat Pembayaran') // Opsional: ganti judul modal
                    ->modalSubmitAction(false) // Opsional: sembunyikan tombol "Submit/Simpan" di modal
                    ->modalCancelActionLabel('Tutup'),
            ])
            ->recordUrl(null)
            ->toolbarActions([
                BulkActionGroup::make([
                    DissociateBulkAction::make(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
