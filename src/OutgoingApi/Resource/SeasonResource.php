<?php

declare(strict_types=1);

namespace OutgoingApi\Resource;

use Computer\Contract\SeasonDTO;
use OutgoingApi\Contract\OutgoingApiDateTimeSerializer;

final class SeasonResource
{
    public static function fromDTO(SeasonDTO $season): array
    {
        return [
            'id' => $season->getId(),
            'driverId' => $season->getDriverId(),
            'userId' => $season->getUser()->getId(),
            'position' => $season->getPosition(),
            'completed' => $season->isCompleted(),
            'completedAt' => OutgoingApiDateTimeSerializer::serialize($season->getCompletedAt()),
            'createdAt' => OutgoingApiDateTimeSerializer::serialize($season->getCreatedAt()),
            'updatedAt' => OutgoingApiDateTimeSerializer::serialize($season->getUpdatedAt()),
        ];
    }
}
