<?php

namespace App\Filament\Mitra\Resources\VenueResource\RelationManagers;

use App\Models\VenuePhoto;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;

class PhotosRelationManager extends RelationManager
{
    protected static string $relationship = 'photos';

    protected static ?string $title = 'Galeri foto';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            FileUpload::make('path')->label('Foto')->image()->required()->maxSize(3072)
                ->disk('public')->directory('venues/gallery')->visibility('public'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('path')
            ->columns([
                ImageColumn::make('path')->label('Foto')->disk('public')->height(80),
            ])
            ->headerActions([CreateAction::make()->label('Tambah foto')])
            ->recordActions([
                DeleteAction::make()->after(fn (VenuePhoto $record) => Storage::disk('public')->delete($record->path)),
            ]);
    }
}
