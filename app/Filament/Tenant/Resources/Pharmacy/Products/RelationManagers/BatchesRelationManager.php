<?php

declare(strict_types=1);

namespace App\Filament\Tenant\Resources\Pharmacy\Products\RelationManagers;

use App\Actions\Tenant\Pharmacy\ReceiveBatch;
use App\Actions\Tenant\Pharmacy\RegisterStockMovement;
use App\Enums\Tenant\Pharmacy\StockMovementType;
use App\Exceptions\Tenant\Pharmacy\InsufficientStockException;
use App\Models\Tenant\Pharmacy\Batch;
use App\Models\Tenant\Pharmacy\Product;
use App\Models\Tenant\User;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use InvalidArgumentException;
use LogicException;

class BatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'batches';

    protected static ?string $title = 'Lotes';

    protected static ?string $modelLabel = 'lote';

    protected static ?string $pluralModelLabel = 'lotes';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('batch_number')
                    ->label('Número de lote')
                    ->required()
                    ->maxLength(64)
                    ->unique(
                        ignoreRecord: true,
                        modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('product_id', $this->product()->id),
                    ),
                DatePicker::make('expires_at')
                    ->label('Vencimiento')
                    ->required(),
                TextInput::make('quantity')
                    ->label('Cantidad recibida')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->hiddenOn('edit'),
                TextInput::make('unit_cost')
                    ->label('Costo unitario')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('batch_number')
            ->defaultSort('expires_at')
            ->columns([
                TextColumn::make('batch_number')
                    ->label('Lote')
                    ->searchable(),
                TextColumn::make('expires_at')
                    ->label('Vencimiento')
                    ->date()
                    ->sortable()
                    ->color(fn (Batch $record): ?string => $record->isExpired() ? 'danger' : null),
                TextColumn::make('quantity')
                    ->label('Cantidad')
                    ->numeric(),
                TextColumn::make('unit_cost')
                    ->label('Costo unitario')
                    ->money(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Recibir lote')
                    ->using(fn (array $data): Batch => app(ReceiveBatch::class)(
                        $this->product(),
                        self::string($data, 'batch_number'),
                        self::string($data, 'expires_at'),
                        self::int($data, 'quantity'),
                        self::string($data, 'unit_cost'),
                        $this->user(),
                    )),
            ])
            ->recordActions([
                Action::make('registerMovement')
                    ->label('Movimiento')
                    ->icon('heroicon-o-arrows-right-left')
                    ->schema([
                        Select::make('type')
                            ->label('Tipo')
                            ->options(StockMovementType::options())
                            ->required(),
                        TextInput::make('quantity')
                            ->label('Cantidad')
                            ->helperText('Entradas y salidas: cantidad positiva. Ajustes: diferencia con signo (p. ej. -2).')
                            ->required()
                            ->integer()
                            ->notIn([0]),
                        TextInput::make('reason')
                            ->label('Motivo')
                            ->maxLength(255),
                    ])
                    ->action(function (Batch $record, array $data, Action $action): void {
                        try {
                            app(RegisterStockMovement::class)(
                                $record,
                                StockMovementType::from(self::string($data, 'type')),
                                self::int($data, 'quantity'),
                                isset($data['reason']) && is_string($data['reason']) && $data['reason'] !== '' ? $data['reason'] : null,
                                $this->user(),
                            );
                        } catch (InsufficientStockException|InvalidArgumentException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                            $action->halt();
                        }

                        Notification::make()->success()->title('Movimiento registrado')->send();
                    }),
                EditAction::make(),
            ]);
    }

    private function product(): Product
    {
        $owner = $this->getOwnerRecord();

        if (! $owner instanceof Product) {
            throw new LogicException('BatchesRelationManager must be attached to a Product.');
        }

        return $owner;
    }

    private function user(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    /** @param  array<array-key, mixed>  $data */
    private static function string(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        return is_scalar($value) ? (string) $value : '';
    }

    /** @param  array<array-key, mixed>  $data */
    private static function int(array $data, string $key): int
    {
        $value = $data[$key] ?? 0;

        return is_numeric($value) ? (int) $value : 0;
    }
}
