<?php

namespace HiEvents\Resources\Attendee;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\Resources\Product\ProductMinimalResourcePublic;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * EMAH: response of GET /public/attendees/get-ticket-info/{attendee_public_id}.
 *
 * Keeps the pre-v2 "ticket" keys so the visitor counter keeps working after tickets became products.
 *
 * @mixin AttendeeDomainObject
 */
class AttendeeCheckinLimitedResourcePublic extends JsonResource
{
    public function toArray(Request $request): array
    {
        $product = fn () => new ProductMinimalResourcePublic($this->getProduct());

        return [
            'id' => $this->getId(),
            'public_id' => $this->getPublicId(),
            'ticket_id' => $this->getProductId(),
            'ticket_price_id' => $this->getProductPriceId(),
            'product_id' => $this->getProductId(),
            'product_price_id' => $this->getProductPriceId(),
            'ticket' => $this->when((bool) $this->getProduct(), $product),
            'product' => $this->when((bool) $this->getProduct(), $product),
        ];
    }
}
