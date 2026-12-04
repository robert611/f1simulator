<?php

declare(strict_types=1);

namespace OutgoingApi\Resource;

use Domain\Contract\DTO\TeamDTO;

final class TeamResource
{
    public static function fromDTO(TeamDTO $team): array
    {
        return [
            'id' => $team->getId(),
            'name' => $team->getName(),
            'picture' => $team->getPicture(),
        ];
    }
}
