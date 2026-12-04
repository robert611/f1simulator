<?php

declare(strict_types=1);

namespace Tests\Unit\OutgoingApi\Resource;

use Domain\Contract\DTO\TrackDTO;
use Domain\Entity\Track;
use OutgoingApi\Resource\TrackResource;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Tests\Common\PrivateProperty;

final class TrackResourceTest extends TestCase
{
    #[Test]
    public function it_maps_track_dto_to_api_representation(): void
    {
        // given
        $track = Track::create('Monaco Grand Prix', 'Circuit de Monaco', 'monaco.png', '43.7347', '7.4206');
        PrivateProperty::set($track, 'id', 12);

        // when
        $result = TrackResource::fromDTO(TrackDTO::fromEntity($track));

        // then
        self::assertEquals([
            'id' => 12,
            'raceName' => 'Monaco Grand Prix',
            'name' => 'Circuit de Monaco',
            'picture' => 'monaco.png',
            'latitude' => '43.7347',
            'longitude' => '7.4206',
        ], $result);
    }
}
