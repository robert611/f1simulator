<?php

declare(strict_types=1);

namespace Tests\Unit\OutgoingApi\Resource;

use Domain\Contract\DTO\DriverDTO;
use Domain\Entity\Driver;
use Domain\Entity\Team;
use OutgoingApi\Resource\DriverResource;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Common\PrivateProperty;

final class DriverResourceTest extends TestCase
{
    #[Test]
    public function it_maps_driver_dto_to_api_representation(): void
    {
        // given
        $team = Team::create('Ferrari', 'ferrari.png');
        PrivateProperty::set($team, 'id', 7);

        // and given
        $driver = Driver::create('Charles', 'Leclerc', $team, 16);
        PrivateProperty::set($driver, 'id', 25);

        // when
        $result = DriverResource::fromDTO(DriverDTO::fromEntity($driver));

        // then
        self::assertEquals([
            'id' => 25,
            'name' => 'Charles',
            'surname' => 'Leclerc',
            'carNumber' => 16,
            'teamId' => 7,
        ], $result);
    }
}
