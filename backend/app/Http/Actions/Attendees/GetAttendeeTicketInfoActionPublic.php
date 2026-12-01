<?php

namespace HiEvents\Http\Actions\Attendees;

use HiEvents\DomainObjects\Generated\AttendeeDomainObjectAbstract;
use HiEvents\DomainObjects\ProductDomainObject;
use HiEvents\DomainObjects\ProductPriceDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Repository\Eloquent\Value\Relationship;
use HiEvents\Repository\Interfaces\AttendeeRepositoryInterface;
use HiEvents\Resources\Attendee\AttendeeCheckinLimitedResourcePublic;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * EMAH: limited ticket info for a scanned attendee (looked up by the public ID in the QR code),
 * used by the external visitor counter.
 */
class GetAttendeeTicketInfoActionPublic extends BaseAction
{
    public function __construct(
        private readonly AttendeeRepositoryInterface $attendeeRepository,
    ) {
    }

    public function __invoke(string $attendeePublicId): JsonResponse|Response
    {
        $attendee = $this->attendeeRepository
            ->loadRelation(new Relationship(
                domainObject: ProductDomainObject::class,
                nested: [
                    new Relationship(
                        domainObject: ProductPriceDomainObject::class,
                    ),
                ],
                name: 'product',
            ))
            ->findFirstWhere([
                AttendeeDomainObjectAbstract::PUBLIC_ID => $attendeePublicId,
            ]);

        if (! $attendee) {
            return $this->notFoundResponse();
        }

        return $this->resourceResponse(AttendeeCheckinLimitedResourcePublic::class, $attendee);
    }
}
