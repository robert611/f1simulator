<?php

declare(strict_types=1);

namespace OutgoingApi\Controller;

use Domain\DomainFacadeInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OutgoingApi\Documentation\DriverDocumentation;
use OutgoingApi\Documentation\FormatNotAcceptableDocumentation;
use OutgoingApi\Documentation\UnauthorizedDocumentation;
use OutgoingApi\Resource\DriverResource;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

final class DriverApiController extends BaseOutgoingApiController
{
    public function __construct(
        private readonly DomainFacadeInterface $domainFacade,
    ) {
    }

    #[OA\Tag(name: 'Drivers')]
    #[OA\Response(
        response: 200,
        description: 'Returns the list of all drivers.',
        content: [
            new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    type: 'array',
                    items: new OA\Items(
                        ref: new Model(type: DriverDocumentation::class),
                    ),
                ),
            ),
            new OA\MediaType(
                mediaType: 'application/xml',
                schema: new OA\Schema(
                    type: 'array',
                    items: new OA\Items(
                        ref: new Model(type: DriverDocumentation::class),
                    ),
                    xml: new OA\Xml(name: 'drivers', wrapped: true),
                ),
            ),
        ],
    )]
    #[OA\Response(
        response: 401,
        description: 'Authentication failed.',
        content: new OA\MediaType(
            mediaType: 'application/problem+json',
            schema: new OA\Schema(ref: new Model(type: UnauthorizedDocumentation::class))
        ),
    )]
    #[OA\Response(
        response: 406,
        description: 'None of the supported formats is acceptable.',
        content: new OA\MediaType(
            mediaType: 'application/problem+json',
            schema: new OA\Schema(ref: new Model(type: FormatNotAcceptableDocumentation::class))
        ),
    )]
    #[Route('/api/drivers', name: 'api_drivers_list', methods: ['GET'])]
    public function list(): Response
    {
        $drivers = array_map(DriverResource::fromDTO(...), $this->domainFacade->getAllDrivers());

        return $this->apiResponse($drivers, xmlRootName: 'drivers', xmlItemName: 'driver');
    }
}
