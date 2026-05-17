<?php

namespace App\Filament\Repartidor\Resources;

use App\Enums\BatchStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Repartidor\Resources\OrderResource\Pages;
use App\Models\Batch;
use App\Models\DriverSession;
use App\Models\Order;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Support\Enums\MaxWidth;
use Filament\Tables;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'Mis entregas';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Pedido';

    protected static ?string $pluralModelLabel = 'Pedidos';

    protected static ?string $slug = 'pedidos';

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();
        if ($user === null) {
            return false;
        }

        return DriverSession::activeForUserId((int) $user->id) !== null;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Stack::make([
                    Tables\Columns\TextColumn::make('public_label_code')
                        ->label('')
                        ->getStateUsing(function (Order $record): HtmlString {
                            $code = e($record->public_label_code ?? '—');

                            return new HtmlString(
                                '<div class="rounded-md border border-gray-300 dark:border-gray-600 bg-gray-100/80 dark:bg-gray-900/50 px-3 py-2 text-center">'.
                                '<span class="text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-400">Código</span>'.
                                '<p class="font-mono text-base font-bold tracking-wider text-gray-900 dark:text-white">'.$code.'</p>'.
                                '</div>'
                            );
                        })
                        ->html()
                        ->searchable(),
                    Tables\Columns\TextColumn::make('zona_origen')
                        ->label('')
                        ->getStateUsing(function (Order $record): HtmlString {
                            $shop = $record->shop;
                            $name = e($shop?->name ?? '—');
                            $addr = trim((string) ($shop?->address ?? ''));
                            $addrOut = e($addr !== '' ? $addr : '—');
                            $phoneRaw = trim((string) ($shop?->phone ?? ''));
                            $phoneHtml = $phoneRaw === ''
                                ? '—'
                                : '<a href="'.e('tel:'.preg_replace('/\s+/', '', $phoneRaw)).'" class="text-primary-600 dark:text-primary-400 font-medium underline decoration-primary-600/30 underline-offset-2">'.e($phoneRaw).'</a>';

                            $iconShop = '<path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H2.36m11.14 0H21m-5.25 0v-9.75m0 9.75h-9.75m0 0V3.75A2.25 2.25 0 015.25 1.5h13.5A2.25 2.25 0 0121 3.75v9.75" />';
                            $iconPin = '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />';
                            $iconPhone = '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />';

                            return new HtmlString(
                                '<div class="rounded-lg border border-primary-200/90 dark:border-primary-500/35 bg-primary-50/70 dark:bg-primary-950/25 p-3 space-y-2">'.
                                '<p class="text-xs font-bold uppercase tracking-wide text-primary-800 dark:text-primary-200">ORIGEN</p>'.
                                self::repartidorInfoRow($iconShop, $name, 'text-primary-600 dark:text-primary-400').
                                self::repartidorInfoRow($iconPin, $addrOut, 'text-primary-600 dark:text-primary-400').
                                self::repartidorInfoRow($iconPhone, $phoneHtml, 'text-primary-600 dark:text-primary-400').
                                '</div>'
                            );
                        })
                        ->html()
                        ->searchable(query: function (Builder $query, string $search): void {
                            $like = '%'.$search.'%';
                            $query->whereHas('shop', function (Builder $q) use ($like): void {
                                $q->where('name', 'like', $like)
                                    ->orWhere('address', 'like', $like)
                                    ->orWhere('phone', 'like', $like);
                            });
                        }),
                    Tables\Columns\TextColumn::make('zona_destino')
                        ->label('')
                        ->getStateUsing(function (Order $record): HtmlString {
                            $nombre = trim((string) ($record->customer_name ?? ''));
                            $nombreOut = e($nombre !== '' ? $nombre : 'Cliente Final');
                            $addr = trim((string) ($record->customer_address ?? ''));
                            $addrOut = e($addr !== '' ? $addr : '—');
                            $phoneRaw = trim((string) ($record->customer_phone ?? ''));
                            $phoneHtml = $phoneRaw === ''
                                ? '—'
                                : '<a href="'.e('tel:'.preg_replace('/\s+/', '', $phoneRaw)).'" class="text-primary-600 dark:text-primary-400 font-medium underline decoration-primary-600/30 underline-offset-2">'.e($phoneRaw).'</a>';

                            $iconUser = '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />';
                            $iconPin = '<path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />';
                            $iconPhone = '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z" />';

                            return new HtmlString(
                                '<div class="rounded-lg border border-gray-200 dark:border-gray-600 bg-gray-50/80 dark:bg-gray-800/50 p-3 space-y-2">'.
                                '<p class="text-xs font-bold uppercase tracking-wide text-gray-700 dark:text-gray-200">DESTINO</p>'.
                                self::repartidorInfoRow($iconUser, $nombreOut, 'text-gray-600 dark:text-gray-400').
                                self::repartidorInfoRow($iconPin, $addrOut, 'text-gray-600 dark:text-gray-400').
                                self::repartidorInfoRow($iconPhone, $phoneHtml, 'text-gray-600 dark:text-gray-400').
                                '</div>'
                            );
                        })
                        ->html()
                        ->searchable(query: function (Builder $query, string $search): void {
                            $like = '%'.$search.'%';
                            $query->where(function (Builder $q) use ($like): void {
                                $q->where('customer_name', 'like', $like)
                                    ->orWhere('customer_address', 'like', $like)
                                    ->orWhere('customer_phone', 'like', $like);
                            });
                        }),
                    Tables\Columns\TextColumn::make('product_price')
                        ->label('')
                        ->icon('heroicon-o-shopping-bag')
                        ->iconColor('gray')
                        ->getStateUsing(function (Order $record): HtmlString {
                            $amount = number_format((float) $record->product_price, 2, ',', '.');

                            return new HtmlString(
                                '<span class="font-bold">Producto:</span> '.$amount.' €'
                            );
                        })
                        ->html()
                        ->wrap(),
                    Tables\Columns\TextColumn::make('delivery_fee')
                        ->label('')
                        ->icon('heroicon-o-truck')
                        ->iconColor('gray')
                        ->getStateUsing(function (Order $record): HtmlString {
                            $amount = number_format((float) $record->delivery_fee, 2, ',', '.');

                            return new HtmlString(
                                '<span class="font-bold">Envío:</span> '.$amount.' €'
                            );
                        })
                        ->html()
                        ->wrap(),
                    Tables\Columns\TextColumn::make('total_to_collect')
                        ->label('')
                        ->icon('heroicon-o-banknotes')
                        ->iconColor('gray')
                        ->getStateUsing(function (Order $record): HtmlString {
                            $total = number_format((float) $record->orderGrandTotal(), 2, ',', '.');

                            return new HtmlString(
                                '<span class="font-bold text-base sm:text-lg">TOTAL A COBRAR:</span> '.
                                '<span class="font-bold text-base sm:text-lg">'.$total.' €</span>'
                            );
                        })
                        ->html()
                        ->wrap(),
                    Tables\Columns\TextColumn::make('payment_badge')
                        ->label('Método de pago')
                        ->badge()
                        ->getStateUsing(function (Order $record): string {
                            return match ($record->payment_method) {
                                PaymentMethod::Cash => PaymentMethod::Cash->driverBadgeLabel(),
                                PaymentMethod::Card => PaymentMethod::Card->driverBadgeLabel(),
                                PaymentMethod::Paid => PaymentMethod::Paid->driverBadgeLabel(),
                                default => 'COBRO EN ENTREGA',
                            };
                        })
                        ->color(fn (Order $record): string => match ($record->payment_method) {
                            PaymentMethod::Cash => 'warning',
                            PaymentMethod::Card => 'info',
                            PaymentMethod::Paid => 'success',
                            default => 'gray',
                        }),
                ])
                    ->space(3),
            ])
            ->contentGrid([
                'default' => 1,
                'sm' => 1,
                'md' => 2,
                'lg' => 2,
                'xl' => 3,
            ])
            ->paginated([12, 24, 48])
            ->defaultSort('created_at', 'desc')
            ->recordUrl(null)
            ->actions([
                Tables\Actions\Action::make('aceptar_lote')
                    ->label('Aceptar lote')
                    ->icon('heroicon-o-cube')
                    ->color('warning')
                    ->button()
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::Pending
                        && $record->driver_id === null
                        && $record->batch_id !== null
                        && $record->batch?->status === BatchStatus::Ready)
                    ->requiresConfirmation()
                    ->modalHeading('¿Aceptar todo el lote?')
                    ->modalDescription('Se asignarán todos los pedidos del lote a ti. Asegúrate de poder cubrirlos.')
                    ->action(function (Order $record): void {
                        if ($record->batch_id === null) {
                            throw ValidationException::withMessages([
                                'order' => 'Este pedido no pertenece a un lote listo.',
                            ]);
                        }

                        DB::transaction(function () use ($record): void {
                            $batch = Batch::query()
                                ->whereKey($record->batch_id)
                                ->lockForUpdate()
                                ->first();

                            if ($batch === null || $batch->status !== BatchStatus::Ready) {
                                throw ValidationException::withMessages([
                                    'order' => 'Este lote ya no está disponible. Actualiza la lista.',
                                ]);
                            }

                            if (! (auth()->user()?->hubs()?->whereKey($batch->hub_id)?->exists() ?? false)) {
                                abort(403, 'No tienes acceso a los pedidos de este núcleo.');
                            }

                            $orders = Order::query()
                                ->where('batch_id', $batch->id)
                                ->where('status', OrderStatus::Pending)
                                ->whereNull('driver_id')
                                ->lockForUpdate()
                                ->get();

                            if ($orders->isEmpty()) {
                                throw ValidationException::withMessages([
                                    'order' => 'No quedan pedidos pendientes en este lote.',
                                ]);
                            }

                            foreach ($orders as $locked) {
                                if (! (auth()->user()?->hubs()?->whereKey($locked->hub_id)?->exists() ?? false)) {
                                    abort(403, 'No tienes acceso a los pedidos de este núcleo.');
                                }

                                $locked->forceFill([
                                    'driver_id' => auth()->id(),
                                    'status' => OrderStatus::Assigned,
                                ])->save();
                            }

                            $batch->forceFill([
                                'status' => BatchStatus::Assigned,
                            ])->save();
                        });
                    }),
                Tables\Actions\Action::make('aceptar_pedido')
                    ->label('Aceptar pedido')
                    ->icon('heroicon-o-hand-raised')
                    ->color('primary')
                    ->button()
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::Pending
                        && $record->driver_id === null
                        && $record->batch_id === null)
                    ->requiresConfirmation()
                    ->modalHeading('¿Aceptar este pedido?')
                    ->modalDescription('Quedará asignado a ti y pasará a estado asignado.')
                    ->action(function (Order $record): void {
                        DB::transaction(function () use ($record): void {
                            $locked = Order::query()
                                ->whereKey($record->id)
                                ->lockForUpdate()
                                ->first();

                            if ($locked === null) {
                                throw ValidationException::withMessages([
                                    'order' => 'No se ha encontrado el pedido.',
                                ]);
                            }

                            if ($locked->driver_id !== null || $locked->status !== OrderStatus::Pending) {
                                throw ValidationException::withMessages([
                                    'order' => 'Este pedido ya ha sido asignado a otro repartidor. Actualiza la lista.',
                                ]);
                            }

                            if (! (auth()->user()?->hubs()?->whereKey($locked->hub_id)?->exists() ?? false)) {
                                abort(403, 'No tienes acceso a los pedidos de este núcleo.');
                            }

                            $locked->forceFill([
                                'driver_id' => auth()->id(),
                                'status' => OrderStatus::Assigned,
                            ])->save();
                        });
                    }),
                Tables\Actions\Action::make('en_ruta')
                    ->label('En ruta')
                    ->icon('heroicon-o-map')
                    ->color('warning')
                    ->button()
                    ->visible(fn (Order $record): bool => $record->status === OrderStatus::Assigned
                        && (int) $record->driver_id === (int) auth()->id())
                    ->action(function (Order $record): void {
                        abort_unless($record->driver_id === auth()->id(), 403);
                        $record->update([
                            'status' => OrderStatus::OnRoute,
                        ]);
                    }),
                Tables\Actions\Action::make('entregado')
                    ->label('Entregado')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->button()
                    ->modalWidth(MaxWidth::Medium)
                    ->modalSubmitActionLabel('Confirmar entrega')
                    ->visible(fn (Order $record): bool => in_array(
                        $record->status,
                        [OrderStatus::Assigned, OrderStatus::OnRoute],
                        true
                    ) && (int) $record->driver_id === (int) auth()->id())
                    ->fillForm(function (Order $record): array {
                        return [
                            'collected_amount' => $record->defaultCollectedAmountForDeliveryForm(),
                            'payment_method' => PaymentMethod::Cash->value,
                        ];
                    })
                    ->form([
                        Forms\Components\Placeholder::make('resumen')
                            ->label('')
                            ->content(function (Order $record): string {
                                $total = $record->orderGrandTotal();

                                return match ($record->payment_method) {
                                    PaymentMethod::Paid => 'Cliente con pago en tienda: cobro esperado 0,00 €.',
                                    default => $record->payment_method === null
                                        ? 'Confirma el cobro al cliente (total pedido '.$total.' €).'
                                        : 'Método indicado por la tienda: '.$record->payment_method->label().'. Debes cobrar '.$total.' €.',
                                };
                            }),
                        Forms\Components\TextInput::make('collected_amount')
                            ->label('Importe cobrado')
                            ->numeric()
                            ->required()
                            ->prefix('€')
                            ->minValue(0)
                            ->step(0.01)
                            ->disabled(fn (Order $record): bool => $record->payment_method === PaymentMethod::Paid)
                            ->dehydrated(),
                        Forms\Components\Radio::make('payment_method')
                            ->label('Cobrado con')
                            ->options([
                                PaymentMethod::Cash->value => 'Efectivo',
                                PaymentMethod::Card->value => 'Datáfono',
                            ])
                            ->inline()
                            ->required(fn (Order $record): bool => $record->payment_method === null)
                            ->visible(fn (Order $record): bool => $record->payment_method === null),
                    ])
                    ->modalHeading('Confirmar entrega y cobro')
                    ->action(function (Order $record, array $data): void {
                        abort_unless($record->driver_id === auth()->id(), 403);

                        $method = $record->payment_method;
                        if ($method === null) {
                            $method = PaymentMethod::from($data['payment_method']);
                        }

                        $collected = number_format((float) $data['collected_amount'], 2, '.', '');
                        $expected = match ($method) {
                            PaymentMethod::Paid => '0.00',
                            default => $record->orderGrandTotal(),
                        };

                        if (bccomp($collected, $expected, 2) !== 0) {
                            throw ValidationException::withMessages([
                                'collected_amount' => 'El importe debe ser '.$expected.' € para cerrar este pedido.',
                            ]);
                        }

                        $record->update([
                            'status' => OrderStatus::Delivered,
                            'delivered_at' => now(),
                            'payment_method' => $method,
                            'collected_amount' => $collected,
                        ]);
                    }),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Pedidos visibles: bolsa (pending sin repartidor y lote listo o sin lote) o pedidos asignados a mí.
     *
     * @return Builder<Order>
     */
    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();
        $hubIds = $user->hubs()->pluck('hubs.id');

        return parent::getEloquentQuery()
            ->where(function (Builder $query) use ($user, $hubIds): void {
                $query->where(function (Builder $sub) use ($hubIds): void {
                    $sub->where('status', OrderStatus::Pending)
                        ->whereNull('driver_id')
                        ->whereIn('hub_id', $hubIds)
                        ->where(function (Builder $inner): void {
                            $inner->whereNull('batch_id')
                                ->orWhereHas('batch', function (Builder $bq): void {
                                    $bq->where('status', BatchStatus::Ready);
                                });
                        });
                })->orWhere('driver_id', $user->id);
            })
            ->with(['shop', 'hub', 'batch.orders']);
    }

    /**
     * Fila con icono (Heroicons outline) y contenido, sin etiqueta de campo.
     */
    private static function repartidorInfoRow(string $pathInnerHtml, string $bodyHtml, string $iconColorClass): string
    {
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true" class="w-5 h-5">'.$pathInnerHtml.'</svg>';

        return '<div class="flex items-start gap-2 text-sm">'.
            '<span class="mt-0.5 shrink-0 '.$iconColorClass.'">'.$svg.'</span>'.
            '<span class="min-w-0 flex-1 break-words">'.$bodyHtml.'</span>'.
            '</div>';
    }
}
