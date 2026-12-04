<?php

declare(strict_types=1);

namespace OutgoingApi\Controller;

use Domain\DomainFacadeInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OutgoingApi\Documentation\TrackDocumentation;
use OutgoingApi\Documentation\IdPathParameter;
use OutgoingApi\Documentation\NotAcceptableResponse;
use OutgoingApi\Documentation\NotFoundResponse;
use OutgoingApi\Documentation\UnauthorizedResponse;
use OutgoingApi\Resource\TrackResource;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

final class TrackApiController extends BaseOutgoingApiController
{
    public function __construct(
        private readonly DomainFacadeInterface $domainFacade,
    ) {
    }

    #[OA\Tag(name: 'Tracks')]
    #[OA\Response(
        response: 200,
        description: 'Returns the list of all tracks.',
        content: [
            new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    type: 'array',
                    items: new OA\Items(
                        ref: new Model(type: TrackDocumentation::class),
                    ),
                ),
            ),
            new OA\MediaType(
                mediaType: 'application/xml',
                schema: new OA\Schema(
                    type: 'array',
                    items: new OA\Items(
                        ref: new Model(type: TrackDocumentation::class),
                    ),
                    xml: new OA\Xml(name: 'tracks', wrapped: true),
                ),
            ),
        ],
    )]
    #[UnauthorizedResponse]
    #[NotAcceptableResponse]
    #[Route('/api/tracks', name: 'api_tracks_list', methods: ['GET'])]
    public function list(): Response
    {
        $tracks = array_map(TrackResource::fromDTO(...), $this->domainFacade->getAllTracks());

        return $this->apiResponse($tracks, xmlRootName: 'tracks', xmlItemName: 'track');
    }

    #[OA\Tag(name: 'Tracks')]
    #[OA\Response(
        response: 200,
        description: 'Returns single track.',
        content: [
            new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(ref: new Model(type: TrackDocumentation::class))
            ),
            new OA\MediaType(
                mediaType: 'application/xml',
                schema: new OA\Schema(ref: new Model(type: TrackDocumentation::class))
            ),
        ],
    )]
    #[UnauthorizedResponse]
    #[IdPathParameter]
    #[NotFoundResponse(title: 'Track not found')]
    #[NotAcceptableResponse]
    #[Route(
        '/api/tracks/{id}',
        name: 'api_tracks_get',
        requirements: ['id' => self::ID_REQUIREMENT],
        methods: ['GET'],
    )]
    public function get(int $id): Response
    {
        $track = $this->domainFacade->getTrackById($id);

        if (null === $track) {
            return $this->resourceNotFound('Track not found');
        }

        return $this->apiResponse(TrackResource::fromDTO($track), xmlRootName: 'track');
    }
}
