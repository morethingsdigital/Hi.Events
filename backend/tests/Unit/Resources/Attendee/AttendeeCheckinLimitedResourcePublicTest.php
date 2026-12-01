<?php

namespace Tests\Unit\Resources\Attendee;

use HiEvents\DomainObjects\AttendeeDomainObject;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\Resources\Attendee\AttendeeCheckinLimitedResourcePublic;
use Illuminate\Http\Request;
use Tests\TestCase;

/**
 * EMAH: the visitor counter reads this response, so its shape must stay stable across upgrades.
 */
class AttendeeCheckinLimitedResourcePublicTest extends TestCase
{
    public function test_keeps_the_legacy_ticket_keys_and_exposes_prices_including_taxes(): void
    {
        $price = (new ProductPriceDomainObject)
            ->setId(30)
            ->setLabel('Early Bird')
            ->setPrice(10.00)
            ->setTaxTotal(1.90)
            ->setFeeTotal(0.50);

        $product = (new ProductDomainObject)
            ->setId(20)
            ->setTitle('Festival Ticket')
            ->setType('PAID')
            ->setEventId(7)
            ->setProductPrices(collect([$price]));

        $attendee = (new AttendeeDomainObject)
            ->setId(1)
            ->setPublicId('A-12345')
            ->setProductId(20)
            ->setProductPriceId(30)
            ->setEmail('attendee@example.com')
            ->setProduct($product);

        $resource = json_decode(
            (new AttendeeCheckinLimitedResourcePublic($attendee))->toJson(),
            true,
        );

        $this->assertSame([
            'id', 'public_id', 'ticket_id', 'ticket_price_id', 'product_id', 'product_price_id', 'ticket', 'product',
        ], array_keys($resource));
        $this->assertSame('A-12345', $resource['public_id']);
        $this->assertSame(20, $resource['ticket_id']);
        $this->assertSame(30, $resource['ticket_price_id']);
        $this->assertSame('Festival Ticket', $resource['ticket']['title']);
        $this->assertSame(7, $resource['ticket']['event_id']);

        $resourcePrice = $resource['ticket']['prices'][0];
        $this->assertEquals(10.00, $resourcePrice['price']);
        $this->assertEquals(11.90, $resourcePrice['price_including_taxes']);
        $this->assertEquals(12.40, $resourcePrice['price_including_taxes_and_fees']);
    }

    public function test_omits_the_ticket_when_the_product_is_not_loaded(): void
    {
        $attendee = (new AttendeeDomainObject)
            ->setId(1)
            ->setPublicId('A-12345')
            ->setProductId(20)
            ->setProductPriceId(30);

        $resource = (new AttendeeCheckinLimitedResourcePublic($attendee))->resolve(Request::create('/'));

        $this->assertArrayNotHasKey('ticket', $resource);
        $this->assertArrayNotHasKey('product', $resource);
        $this->assertArrayNotHasKey('email', $resource);
    }
}
