<?php

declare(strict_types=1);

namespace OutgoingApi\Contract;

use DateTimeImmutable;
use OutgoingApi\Entity\ApiToken;

final class ApiTokenDTO
{
    private DateTimeImmutable $updatedAt;

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function fromEntity(ApiToken $apiToken): self
    {
        $dto = new self();
        $dto->updatedAt = $apiToken->getUpdatedAt();

        return $dto;
    }
}
