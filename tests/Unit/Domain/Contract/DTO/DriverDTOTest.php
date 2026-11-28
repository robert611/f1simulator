<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Contract\DTO;

use Domain\Contract\DTO\DriverDTO;
use Domain\Entity\Driver;
use Domain\Entity\Team;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Common\PrivateProperty;

final class DriverDTOTest extends TestCase
{
    #[Test]
    public function dto_can_be_serialized(): void
    {
        // given
        $team = Team::create('Ferrari', 'ferrari.png');
        PrivateProperty::set($team, 'id', 7);

        // and given
        $driver = Driver::create('Charles', 'Leclerc', $team, 16);
        PrivateProperty::set($driver, 'id', 25);

        // when
        $driverDTO = DriverDTO::fromEntity($driver);

        // then
        self::assertEquals([
            'id' => 25,
            'name' => 'Charles',
            'surname' => 'Leclerc',
            'carNumber' => 16,
            'teamId' => 7,
        ], $driverDTO->jsonSerialize());
    }
}
