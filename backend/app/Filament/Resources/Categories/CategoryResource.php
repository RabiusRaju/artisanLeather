<?php

namespace App\Filament\Resources\Categories;

use App\Enums\NavigationGroupEnum;
use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    public static function getNavigationIcon(): string
    {
        return 'heroicon-o-tag';
    }

    public static function getNavigationGroup(): string
    {
        return NavigationGroupEnum::Catalogue->value;
    }

    public static function getNavigationSort(): int
    {
        return 1;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Tabs::make('Category')->tabs([
                Tab::make('English')->icon('heroicon-o-information-circle')->schema([
                    Section::make('Category Content (English)')->columns(2)->schema([
                        TextInput::make('name')
                            ->required()
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, $set) => $set('slug', Str::slug($state))),
                        TextInput::make('slug')->required()->unique(ignoreRecord: true),
                        Textarea::make('description')
                            ->label('Collection Description')
                            ->rows(4)
                            ->columnSpanFull(),
                        Textarea::make('selection_guide')
                            ->label('Product Selection Guidance')
                            ->rows(4)
                            ->columnSpanFull(),
                        Repeater::make('related_links')
                            ->label('Related Journal Links')
                            ->schema([
                                TextInput::make('label')->required()->maxLength(120),
                                TextInput::make('label_ar')->label('Arabic Label')->maxLength(120),
                                TextInput::make('url')->required()->startsWith('/blog/'),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                        TextInput::make('image_alt')
                            ->label('Image ALT Text (English)')
                            ->maxLength(125)
                            ->columnSpanFull(),
                    ]),
                ]),

                Tab::make('Arabic / عربي')->icon('heroicon-o-language')->schema([
                    Section::make('Category Content (Arabic)')->schema([
                        TextInput::make('name_ar')->label('Name (Arabic)'),
                        Textarea::make('description_ar')
                            ->label('Collection Description (Arabic)')
                            ->rows(4),
                        Textarea::make('selection_guide_ar')
                            ->label('Product Selection Guidance (Arabic)')
                            ->rows(4),
                        TextInput::make('image_alt_ar')
                            ->label('Image ALT Text (Arabic)')
                            ->maxLength(125),
                    ]),
                ]),

                Tab::make('SEO')->icon('heroicon-o-magnifying-glass')->schema([
                    Section::make('SEO (English)')->schema([
                        TextInput::make('meta_title')
                            ->label('SEO Title (English)')
                            ->maxLength(60),
                        Textarea::make('meta_description')
                            ->label('SEO Description (English)')
                            ->rows(3)
                            ->maxLength(160),
                    ]),
                    Section::make('SEO (Arabic)')->schema([
                        TextInput::make('meta_title_ar')
                            ->label('SEO Title (Arabic)')
                            ->maxLength(60),
                        Textarea::make('meta_description_ar')
                            ->label('SEO Description (Arabic)')
                            ->rows(3)
                            ->maxLength(160),
                    ]),
                ]),

                Tab::make('Image & Status')->icon('heroicon-o-photo')->schema([
                    Section::make('Homepage Collection Card Image')
                        ->description('This image appears on the homepage and collection navigation cards.')
                        ->schema([
                            FileUpload::make('image')
                                ->label('Upload Image')
                                ->image()
                                ->imageEditor()
                                ->directory('categories')
                                ->disk('public')
                                ->visibility('public')
                                ->maxSize(4096)
                                ->helperText('Recommended: portrait image around 900×1200px.'),
                        ]),
                    Section::make('Display')->columns(2)->schema([
                        TextInput::make('sort_order')->numeric()->default(0),
                        Toggle::make('is_active')->default(true),
                    ]),
                ]),
            ])->persistTabInQueryString(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')->disk('public')->square()->size(48),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('name_ar')->label('Arabic'),
                TextColumn::make('products_count')->counts('products')->label('Products'),
                IconColumn::make('is_active')->boolean(),
                TextColumn::make('sort_order')->sortable(),
                TextColumn::make('updated_at')->dateTime()->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('sort_order')
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCategories::route('/'),
            'create' => Pages\CreateCategory::route('/create'),
            'edit' => Pages\EditCategory::route('/{record}/edit'),
        ];
    }
}
