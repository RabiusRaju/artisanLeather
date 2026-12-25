<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Support\Jacket;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        Log::info('EditProduct::save', [
            'product_id' => $this->getRecord()?->id,
            'data_keys' => array_keys($data),
        ]);

        return $data;
    }

    protected function afterSave(): void
    {
        Log::info('EditProduct::afterSave', [
            'product_id' => $this->getRecord()?->id,
            'images_count' => $this->getRecord()?->images()->count(),
        ]);
    }

    #[Locked]
    public ?string $variantVersion = null;

    protected ?bool $hasDatabaseTransactions = true;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        if ($this->record->jacket) {
            $data['jacket'] = $this->record->jacket;
            $data['sized'] = true;
            $data['override_chart'] = ! empty($data['jacket']['guide']);
            $this->record->unsetRelation('variants');
            $data['jacket']['variants'] = $this->record->variants->map(fn ($row) => $row->except(['id', 'product_id', 'created_at', 'updated_at', 'sort_order']))->all();
            $this->variantVersion = $data['jacket']['revision'] = $this->record->variantRevision();
        }
        if (! $this->record->jacket) {
            unset($data['jacket']);
        }

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record->jacket && empty($this->data['sized'])) {
            unset($data['jacket'],$data['size_guide_id']);
        } elseif ($record->jacket && empty($data['jacket'])) {
            throw ValidationException::withMessages(['data.jacket.variants' => 'Reload the complete jacket configuration.']);
        } elseif (empty($this->data['override_chart'])) {
            unset($data['jacket']['guide']);
        }
        try {
            $updated = Jacket::save($record, $data, $this->variantVersion);
            $record->setRawAttributes($updated->getAttributes(), true);
            $record->unsetRelation('variants')->unsetRelation('sizeGuide');
            if ($record->jacket) {
                $this->variantVersion = $this->data['jacket']['revision'] = $record->variantRevision();
            }

            return $record;
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(['data.jacket.variants' => $error->validator->errors()->all()]);
        }
    }
}
