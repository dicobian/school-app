<?php

namespace App\Filament\Resources\Bills\Schemas;

use App\Models\AcademicYear;
use App\Models\Bill;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Utilities\Get;
use App\Models\ElementaryStudent;
use App\Models\Classroom;
use App\Models\FeeType;
use Carbon\Traits\Date;
use Filament\Support\RawJs;

class BillForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('classroom_id')
                    ->label('Kelas')
                    ->options(Classroom::pluck('name', 'id')) // langsung dari model Classroom
                    ->live() // live ini agar setiap perubahan terjadi maka akan mentrigger fungsi yang diperlukan
                    ->dehydrated(false) // <-- PENTING: jangan disimpan ke tabel bills
                    ->afterStateUpdated(fn (Set $set) => $set('student_id', null)), // fungsi untuk mentrigger mengkosongkan data siswa ketika terjadi perubahan, mengkosongkan untuk diisi dengan data lain agar tidak tercampur

                Select::make('student_id')
                    ->label('Nama Siswa')
                    ->options(function (Get $get) {
                        $kelasId = $get('classroom_id');
                        if (!$kelasId) return [];
                        return ElementaryStudent::where('classroom_id', $kelasId)
                            ->pluck('nama', 'id');
                    })
                    ->live()
                    ->disabled(fn (Get $get) => !$get('classroom_id'))
                    ->required()
                    ->searchable(), // seaarchable ini menjadikan dropdown punya fitur pencarian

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
                TextInput::make('nama_tagihan')
                    ->label('Nama Tagihan'),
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
                DatePicker::make('due_date')
                    ->label('Jatuh Tempo'),
                Select::make('tahun_ajaran')
                    ->label('Tahun Ajaran')
                    ->options(function () {
                        return AcademicYear::pluck('name', 'name');
                    })
            ]);
    }
}
