<?php

declare(strict_types=1);

namespace OutgoingApi\Resource;

use Domain\Contract\DTO\DriverDTO;

final class DriverResource
{
    public static function fromDTO(DriverDTO $driver): array
    {
        return [
            'id' => $driver->getId(),
            'name' => $driver->getName(),
            'surname' => $driver->getSurname(),
            'carNumber' => $driver->getCarNumber(),
            'teamId' => $driver->getTeam()->getId(),
        ];
    }
}
