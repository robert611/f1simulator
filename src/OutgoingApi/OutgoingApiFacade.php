<?php

declare(strict_types=1);

namespace OutgoingApi;

use OutgoingApi\Contract\ApiTokenDTO;
use OutgoingApi\Service\ApiTokenService;
use Security\Entity\User;

final readonly class OutgoingApiFacade implements OutgoingApiFacadeInterface
{
    public function __construct(
        private ApiTokenService $apiTokenService,
    ) {
    }

    public function getUserApiToken(User $user): ?ApiTokenDTO
    {
        $apiToken = $this->apiTokenService->getUserToken($user);

        if (null === $apiToken) {
            return null;
        }

        return ApiTokenDTO::fromEntity($apiToken);
    }

    public function generateApiToken(User $user): string
    {
        return $this->apiTokenService->generate($user);
    }
}
