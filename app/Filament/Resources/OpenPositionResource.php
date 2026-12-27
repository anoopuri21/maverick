<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OpenPositionResource\Pages;
use App\Models\OpenPosition;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OpenPositionResource extends Resource
{
    protected static ?string $model = OpenPosition::class;

    protected static ?string $navigationIcon = 'heroicon-o-briefcase';

    protected static ?string $navigationGroup = 'Global Content';

    protected static ?string $navigationLabel = 'Open Positions';

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('slug')
                    ->label('URL Slug')
                    ->maxLength(255)
                    // Rule::unique() queries the underlying table directly,
                    // so soft-deleted rows are included just like the unique
                    // index. Do not add withoutTrashed() here.
                    ->unique(ignoreRecord: true)
                    ->helperText('Leave blank to generate a slug from the title.'),
                Forms\Components\Grid::make(2)->schema([
                    Forms\Components\TextInput::make('department')->maxLength(255),
                    Forms\Components\TextInput::make('location')->maxLength(255),
                ]),
                Forms\Components\Select::make('employment_type')
                    ->options([
                        'Full-time' => 'Full-time',
                        'Part-time' => 'Part-time',
                        'Contract' => 'Contract',
                        'Internship' => 'Internship',
                        'Other' => 'Other',
                    ]),
                Forms\Components\Textarea::make('summary')
                    ->rows(3)
                    ->maxLength(1000)
                    ->columnSpanFull(),
                Forms\Components\RichEditor::make('description')
                    ->label('Job Description')
                    ->columnSpanFull(),
                Forms\Components\RichEditor::make('responsibilities')
                    ->columnSpanFull(),
                Forms\Components\RichEditor::make('requirements')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('salary_range')
                    ->label('Salary Range')
                    ->maxLength(255),
                Forms\Components\Grid::make(3)->schema([
                    Forms\Components\TextInput::make('sort_order')
                        ->numeric()
                        ->default(0)
                        ->helperText('Lower number = shown first'),
                    Forms\Components\Toggle::make('is_active')
                        ->default(true),
                    Forms\Components\DatePicker::make('closed_at')
                        ->label('Closing Date')
                        ->nullable(),
                ])->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->sortable(),
                Tables\Columns\TextColumn::make('title')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('department')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('location')->searchable()->toggleable(),
                Tables\Columns\TextColumn::make('employment_type')->badge()->toggleable(),
                Tables\Columns\TextColumn::make('closed_at')->date()->toggleable(),
                Tables\Columns\ToggleColumn::make('is_active'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueLabel('Active only')
                    ->falseLabel('Inactive only')
                    ->placeholder('All'),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOpenPositions::route('/'),
            'create' => Pages\CreateOpenPosition::route('/create'),
            'edit' => Pages\EditOpenPosition::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
