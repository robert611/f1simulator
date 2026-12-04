<?php

declare(strict_types=1);

namespace OutgoingApi\Controller;

use Doctrine\DBAL\Connection;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use OutgoingApi\Documentation\NotAcceptableResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Throwable;

final class HealthApiController extends BaseOutgoingApiController
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    #[OA\Tag(name: 'Health')]
    #[Security(name: null)]
    #[OA\Response(
        response: 200,
        description: 'API and its database are up.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'status',
                    type: 'string',
                    example: 'ok',
                ),
            ],
        ),
    )]
    #[OA\Response(
        response: 503,
        description: 'Database is unreachable.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(
                    property: 'status',
                    type: 'string',
                    example: 'error',
                ),
            ],
        ),
    )]
    #[NotAcceptableResponse]
    #[Route('/api/health', name: 'api_health', methods: ['GET'])]
    public function health(): Response
    {
        try {
            $this->connection->executeQuery('SELECT 1');
        } catch (Throwable) {
            return $this->apiResponse(['status' => 'error'], 'health', status: Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->apiResponse(['status' => 'ok'], 'health');
    }
}
