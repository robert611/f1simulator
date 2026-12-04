<?php

declare(strict_types=1);

namespace OutgoingApi\Documentation;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TrackDocumentation',
    title: 'Track',
    description: 'Track representation.',
    type: 'object',
    xml: new OA\Xml(name: 'track'),
)]
final class TrackDocumentation
{
    #[OA\Property(
        type: 'integer',
        example: 1000,
        nullable: false,
    )]
    public int $id;

    #[OA\Property(
        type: 'string',
        example: 'Monaco Grand Prix',
        nullable: false,
    )]
    public string $raceName;

    #[OA\Property(
        type: 'string',
        example: 'Circuit de Monaco',
        nullable: false,
    )]
    public string $name;

    #[OA\Property(
        type: 'string',
        example: 'monaco.png',
        nullable: false,
    )]
    public string $picture;

    #[OA\Property(
        type: 'string',
        example: '43.7347',
        nullable: false,
    )]
    public string $latitude;

    #[OA\Property(
        type: 'string',
        example: '7.4206',
        nullable: false,
    )]
    public string $longitude;
}
