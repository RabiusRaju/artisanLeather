<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Support\Jacket;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CreateProduct extends CreateRecord
{
    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected static string $resource = ProductResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    protected function handleRecordCreation(array $data): Model
    {
        if (empty($this->data['sized'])) {
            unset($data['jacket'],$data['size_guide_id']);
        } elseif (empty($this->data['override_chart'])) {
            unset($data['jacket']['guide']);
        }
        try {
            return Jacket::save(new Product, $data);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(['data.jacket.variants' => $error->validator->errors()->all()]);
        }
    }
}
