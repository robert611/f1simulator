<?php

declare(strict_types=1);

namespace OutgoingApi\Controller;

use Domain\DomainFacadeInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OutgoingApi\Documentation\DriverDocumentation;
use OutgoingApi\Documentation\IdPathParameter;
use OutgoingApi\Documentation\NotAcceptableResponse;
use OutgoingApi\Documentation\NotFoundResponse;
use OutgoingApi\Documentation\UnauthorizedResponse;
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
    #[UnauthorizedResponse]
    #[NotAcceptableResponse]
    #[Route('/api/drivers', name: 'api_drivers_list', methods: ['GET'])]
    public function list(): Response
    {
        $drivers = array_map(DriverResource::fromDTO(...), $this->domainFacade->getAllDrivers());

        return $this->apiResponse($drivers, xmlRootName: 'drivers', xmlItemName: 'driver');
    }

    #[OA\Tag(name: 'Drivers')]
    #[OA\Response(
        response: 200,
        description: 'Returns single driver.',
        content: [
            new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(ref: new Model(type: DriverDocumentation::class))
            ),
            new OA\MediaType(
                mediaType: 'application/xml',
                schema: new OA\Schema(ref: new Model(type: DriverDocumentation::class))
            ),
        ],
    )]
    #[UnauthorizedResponse]
    #[IdPathParameter]
    #[NotFoundResponse(title: 'Driver not found')]
    #[NotAcceptableResponse]
    #[Route(
        '/api/drivers/{id}',
        name: 'api_drivers_get',
        requirements: ['id' => self::ID_REQUIREMENT],
        methods: ['GET'],
    )]
    public function get(int $id): Response
    {
        $driver = $this->domainFacade->getDriverById($id);

        if (null === $driver) {
            return $this->resourceNotFound('Driver not found');
        }

        return $this->apiResponse(DriverResource::fromDTO($driver), xmlRootName: 'driver');
    }
}
