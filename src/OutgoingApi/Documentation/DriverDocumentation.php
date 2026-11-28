<?php

declare(strict_types=1);

namespace OutgoingApi\Documentation;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'DriverDocumentation',
    title: 'Driver',
    description: 'Driver representation.',
    type: 'object',
    xml: new OA\Xml(name: 'driver'),
)]
final class DriverDocumentation
{
    #[OA\Property(
        type: 'integer',
        example: 1000,
        nullable: false,
    )]
    public int $id;

    #[OA\Property(
        type: 'string',
        example: 'Charles',
        nullable: false,
    )]
    public string $name;

    #[OA\Property(
        type: 'string',
        example: 'Leclerc',
        nullable: false,
    )]
    public string $surname;

    #[OA\Property(
        type: 'integer',
        example: 16,
        nullable: false,
    )]
    public int $carNumber;

    #[OA\Property(
        type: 'integer',
        example: 1000,
        nullable: false,
    )]
    public int $teamId;
}
