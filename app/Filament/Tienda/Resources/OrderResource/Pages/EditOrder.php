<?php

namespace App\Filament\Tienda\Resources\OrderResource\Pages;

use App\Filament\Tienda\Resources\OrderResource;
use App\Models\Order;
use App\Support\DeliveryPricing;
use App\Support\FeeMargins;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string | Htmlable
    {
        $record = $this->getRecord();
        if (filled($record->public_label_code)) {
            return 'Editar pedido '.$record->public_label_code;
        }

        return 'Editar pedido #'.$record->getKey();
    }

    protected function getRedirectUrl(): ?string
    {
        return OrderResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Order $order */
        $order = $this->getRecord();
        $order->loadMissing('shop.hub');

        $shop = $order->shop;
        if ($shop === null) {
            throw ValidationException::withMessages([
                'shop' => 'El pedido no tiene tienda asociada.',
            ]);
        }

        $feeType = DeliveryPricing::resolveFeeTypeForShop($shop, (bool) $order->is_vip);

        if (! DeliveryPricing::feeExists($feeType, $shop)) {
            throw ValidationException::withMessages([
                'product_price' => 'La tarifa automática no está configurada para su zona o grupo de precios. Contacte con administración.',
            ]);
        }

        $data['fee_type'] = $feeType->value;
        $data['delivery_fee'] = FeeMargins::expectedDeliveryTotal($feeType, $shop);
        $data['hub_id'] = $shop->hub_id;

        return $data;
    }
}
