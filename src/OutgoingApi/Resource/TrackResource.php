<?php

declare(strict_types=1);

namespace OutgoingApi\Resource;

use Domain\Contract\DTO\TrackDTO;

final class TrackResource
{
    public static function fromDTO(TrackDTO $track): array
    {
        return [
            'id' => $track->getId(),
            'raceName' => $track->getRaceName(),
            'name' => $track->getName(),
            'picture' => $track->getPicture(),
            'latitude' => $track->getLatitude(),
            'longitude' => $track->getLongitude(),
        ];
    }
}
