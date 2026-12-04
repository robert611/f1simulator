<?php

declare(strict_types=1);

namespace Tests\Unit\OutgoingApi\Resource;

use Domain\Contract\DTO\TeamDTO;
use Domain\Entity\Team;
use OutgoingApi\Resource\TeamResource;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Common\PrivateProperty;

final class TeamResourceTest extends TestCase
{
    #[Test]
    public function it_maps_team_dto_to_api_representation(): void
    {
        // given
        $team = Team::create('Ferrari', 'ferrari.png');
        PrivateProperty::set($team, 'id', 7);

        // when
        $result = TeamResource::fromDTO(TeamDTO::fromEntity($team));

        // then
        self::assertEquals([
            'id' => 7,
            'name' => 'Ferrari',
            'picture' => 'ferrari.png',
        ], $result);
    }
}
