<?php

namespace App\Filament\Resources\TransaksiPembayarans\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use App\Models\Bill;
use App\Models\Classroom;
use App\Models\ElementaryStudent;
use Filament\Schemas\Components\Grid;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\RawJs;

class TransaksiPembayaranForm
{
    public static function configure(Schema $schema, ?int $studentId = null): Schema
    {
        return $schema->components([
            Select::make('classroom_id')
                    ->label('Kelas')
                    ->options(Classroom::pluck('name', 'id')) // langsung dari model Classroom
                    ->live() // live ini agar setiap perubahan terjadi maka akan mentrigger fungsi yang diperlukan
                    ->dehydrated(false) // <-- PENTING: jangan disimpan ke tabel bills
                    ->afterStateUpdated(fn (Set $set) => $set('student_id', null)),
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
                ->label('Nama Pembayaran')
                ->required(),
            TextInput::make('keterangan')
                ->label('Keterangan'),

            DatePicker::make('tanggal_bayar')->default(today())->required(),

            Select::make('metode')
                ->options(['cash' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS'])
                ->default('cash')
                ->required(),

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
                ->state(fn (Get $get) => 'Rp ' . number_format(
                    collect($get('items') ?? [])->where('pilih', true)->sum('bayar'),
                    0, ',', '.'
                )),
        ]);
    }

    public static function outstandingItems(int $studentId): array
    {
        if (! $studentId) {
            return [];
        }

        return Bill::where('student_id', $studentId)
            ->whereIn('status', ['belum_lunas', 'terbayar_sebagian'])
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
}
