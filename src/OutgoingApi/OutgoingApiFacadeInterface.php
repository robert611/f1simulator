<?php

declare(strict_types=1);

namespace OutgoingApi;

use OutgoingApi\Contract\ApiTokenDTO;
use Security\Entity\User;

interface OutgoingApiFacadeInterface
{
    public function getUserApiToken(User $user): ?ApiTokenDTO;

    /**
     * Creates a token for the user, or replaces the existing one (the old token stops working immediately).
     *
     * @return string The plain token. Only its hash is stored, so this is the only chance to show it to the user.
     */
    public function generateApiToken(User $user): string;
}
