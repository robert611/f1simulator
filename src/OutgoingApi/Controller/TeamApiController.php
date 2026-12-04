<?php

declare(strict_types=1);

namespace OutgoingApi\Controller;

use Domain\DomainFacadeInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OutgoingApi\Documentation\TeamDocumentation;
use OutgoingApi\Documentation\IdPathParameter;
use OutgoingApi\Documentation\NotAcceptableResponse;
use OutgoingApi\Documentation\NotFoundResponse;
use OutgoingApi\Documentation\UnauthorizedResponse;
use OutgoingApi\Resource\TeamResource;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use OpenApi\Attributes as OA;

final class TeamApiController extends BaseOutgoingApiController
{
    public function __construct(
        private readonly DomainFacadeInterface $domainFacade,
    ) {
    }

    #[OA\Tag(name: 'Teams')]
    #[OA\Response(
        response: 200,
        description: 'Returns the list of all teams.',
        content: [
            new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(
                    type: 'array',
                    items: new OA\Items(
                        ref: new Model(type: TeamDocumentation::class),
                    ),
                ),
            ),
            new OA\MediaType(
                mediaType: 'application/xml',
                schema: new OA\Schema(
                    type: 'array',
                    items: new OA\Items(
                        ref: new Model(type: TeamDocumentation::class),
                    ),
                    xml: new OA\Xml(name: 'teams', wrapped: true),
                ),
            ),
        ],
    )]
    #[UnauthorizedResponse]
    #[NotAcceptableResponse]
    #[Route('/api/teams', name: 'api_teams_list', methods: ['GET'])]
    public function list(): Response
    {
        $teams = array_map(TeamResource::fromDTO(...), $this->domainFacade->getAllTeams());

        return $this->apiResponse($teams, xmlRootName: 'teams', xmlItemName: 'team');
    }

    #[OA\Tag(name: 'Teams')]
    #[OA\Response(
        response: 200,
        description: 'Returns single team.',
        content: [
            new OA\MediaType(
                mediaType: 'application/json',
                schema: new OA\Schema(ref: new Model(type: TeamDocumentation::class))
            ),
            new OA\MediaType(
                mediaType: 'application/xml',
                schema: new OA\Schema(ref: new Model(type: TeamDocumentation::class))
            ),
        ],
    )]
    #[UnauthorizedResponse]
    #[IdPathParameter]
    #[NotFoundResponse(title: 'Team not found')]
    #[NotAcceptableResponse]
    #[Route(
        '/api/teams/{id}',
        name: 'api_teams_get',
        requirements: ['id' => self::ID_REQUIREMENT],
        methods: ['GET'],
    )]
    public function get(int $id): Response
    {
        $team = $this->domainFacade->getTeamById($id);

        if (null === $team) {
            return $this->resourceNotFound('Team not found');
        }

        return $this->apiResponse(TeamResource::fromDTO($team), xmlRootName: 'team');
    }
}
