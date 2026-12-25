<?php

namespace App\Filament\Resources\Products;

use App\Models\Product;
use App\Models\SizeGuide;
use App\Support\Jacket;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Illuminate\Validation\ValidationException;

class JacketForm
{
    public static function chart(): array
    {
        return [
            Select::make('audience')->options(['men' => 'Men', 'women' => 'Women', 'unisex' => 'Unisex'])->required(),
            Select::make('kind')->options(['garment' => 'Garment', 'body' => 'Body'])->required(),
            Textarea::make('instructions')->required(),
            Textarea::make('instructions_ar')->required(),
            Repeater::make('rows')->label('Approved measurements (cm)')->schema([
                self::size(),
                ...array_map(fn ($key) => TextInput::make($key)->numeric()->minValue(0.1)->maxValue(500), Jacket::FIELDS),
            ])->columns(4)->columnSpanFull()->required(),
        ];
    }

    private static function size(): Select
    {
        return Select::make('size')->options(array_combine(Jacket::SIZES, Jacket::SIZES))
            ->searchable()->createOptionForm([TextInput::make('code')->required()->regex('/^[A-Z0-9][A-Z0-9.\-]{0,31}$/D')])
            ->createOptionUsing(fn (array $data) => $data['code'])
            ->getOptionLabelUsing(fn ($value) => $value)->required();
    }

    public static function export(array $config): array
    {
        unset($config['revision']);
        foreach (['variants', 'limits', 'guide.rows'] as $path) {
            if (is_array(data_get($config, $path))) {
                data_set($config, $path, array_values(data_get($config, $path)));
            }
        }
        foreach ($config['variants'] ?? [] as $key => $row) {
            if (is_array($row['image'] ?? null)) {
                $config['variants'][$key]['image'] = collect($row['image'])->filter(fn ($file) => is_string($file))->first();
            }
        }

        return $config;
    }

    public static function fields(): array
    {
        $guide = [TextInput::make('name')->required()->maxLength(255), Section::make('Chart')->statePath('chart')->schema(self::chart())];
        $validate = function (array $data) {
            validator($data, ['name' => 'required|string|max:255', ...Jacket::chartRules('chart')])->validate();
            Jacket::checkRows($data['chart']);
            $data['chart']['rows'] = array_values($data['chart']['rows']);

            return $data;
        };

        return [
            Toggle::make('sized')->label('Jacket sizes and variants')->helperText('Use the variant quantity for jackets, not the general stock field.')->live()->dehydrated(false)
                ->disabled(fn ($record) => (bool) $record?->jacket)
                ->afterStateUpdated(function ($set, $record, $state) {
                    if ($state && ! $record) {
                        $set('is_active', false);
                    }
                }),
            Section::make('Jacket configuration')->visible(fn ($get) => $get('sized'))->schema([
                Hidden::make('jacket.revision')->dehydrated(false),
                Select::make('jacket.mode')->options(['ready_stock' => 'Ready stock', 'pre_order' => 'Pre-order', 'made_to_order' => 'Made to order', 'enquiry_only' => 'Enquiry only'])->required()->live()->afterStateUpdated(function ($set, $state) {
                    $set('cta_type', Jacket::MODES[$state] ?? 'add_to_cart');
                    $set('cta_label', null);
                    $set('cta_label_ar', null);
                    if ($state === 'enquiry_only') {
                        $set('price', null);
                    }
                }),
                Select::make('jacket.gender')->options(['men' => 'Men', 'women' => 'Women', 'unisex' => 'Unisex'])->required(),
                ...array_merge(...array_map(fn ($field) => [Textarea::make('jacket.'.$field)->label(str_replace('_', ' ', $field)), Textarea::make('jacket.'.$field.'_ar')->label($field.' AR')], Jacket::ATTRIBUTES)),
                Select::make('size_guide_id')->relationship('sizeGuide', 'name')->dehydrated()->saveRelationshipsUsing(null)->searchable()->preload()
                    ->createOptionForm($guide)->createOptionUsing(function (array $data) use ($validate) {
                        $data = $validate($data);
                        if (SizeGuide::where('name', $data['name'])->exists()) {
                            throw ValidationException::withMessages(['name' => 'Choose a different guide name.']);
                        }

                        return SizeGuide::create($data)->id;
                    })
                    ->editOptionForm($guide)->updateOptionUsing(function (array $data, $get) use ($validate) {
                        $guide = SizeGuide::findOrFail($get('size_guide_id'));
                        if (SizeGuide::where('name', $data['name'])->whereKeyNot($guide->id)->exists()) {
                            throw ValidationException::withMessages(['name' => 'Choose a new guide name.']);
                        }
                        if (Product::where('size_guide_id', $guide->id)->exists()) {
                            throw ValidationException::withMessages(['name' => 'Create a new version of an assigned guide.']);
                        }

                        return $guide->update($validate($data));
                    })
                    ->helperText('Version assigned guides by creating a new one.'),
                Toggle::make('override_chart')->label('Use product chart instead')->live()->dehydrated(false),
                Section::make('Override')->statePath('jacket.guide')->visible(fn ($get) => $get('override_chart'))->schema(self::chart())->columnSpanFull(),
                Repeater::make('jacket.limits')->label('Custom Size body limits (cm)')->defaultItems(0)->schema([
                    Select::make('field')->options(array_combine(Jacket::FIELDS, Jacket::FIELDS))->required(),
                    TextInput::make('min')->numeric()->required(), TextInput::make('max')->numeric()->required(),
                    Toggle::make('required')->default(true),
                ])->columns(4)->columnSpanFull(),
                Repeater::make('jacket.variants')->label('Variants — sequence is display order; deactivate rather than delete')->schema([
                    self::size(), TextInput::make('sku')->required()->maxLength(64), TextInput::make('color')->required(), TextInput::make('color_ar')->required(),
                    TextInput::make('price')->label('Override OMR')->numeric()->minValue(0.001),
                    TextInput::make('quantity')->label('Ready stock')->integer()->minValue(0)->required()->default(0),
                    Toggle::make('active')->default(false), Toggle::make('available')->default(false),
                    FileUpload::make('image')->disk('public')->directory('products')->image()->maxSize(5120)->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                ])->maxItems(200)->columns(4)->columnSpanFull()->required(),
            ])->columns(2)->columnSpanFull(),
        ];
    }
}
