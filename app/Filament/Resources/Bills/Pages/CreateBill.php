<?php

namespace App\Filament\Resources\Bills\Pages;

use App\Filament\Resources\Bills\BillResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Override;

class CreateBill extends CreateRecord
{
    protected static string $resource = BillResource::class;

    #[Override]
    protected function handleRecordCreation(array $data): Model
    {
        dd($data);
        return parent::handleRecordCreation($data);
    }
}
