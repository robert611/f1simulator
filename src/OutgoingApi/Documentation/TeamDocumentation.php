<?php

declare(strict_types=1);

namespace OutgoingApi\Documentation;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'TeamDocumentation',
    title: 'Team',
    description: 'Team representation.',
    type: 'object',
    xml: new OA\Xml(name: 'team'),
)]
final class TeamDocumentation
{
    #[OA\Property(
        type: 'integer',
        example: 1000,
        nullable: false,
    )]
    public int $id;

    #[OA\Property(
        type: 'string',
        example: 'Ferrari',
        nullable: false,
    )]
    public string $name;

    #[OA\Property(
        type: 'string',
        example: 'ferrari.png',
        nullable: false,
    )]
    public string $picture;
}
