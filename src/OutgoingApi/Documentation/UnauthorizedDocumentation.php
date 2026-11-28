<?php

declare(strict_types=1);

namespace OutgoingApi\Documentation;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'UnauthorizedDocumentation',
    title: 'Unauthorized',
    description: 'Missing or rejected API token representation.',
    type: 'object',
)]
final class UnauthorizedDocumentation
{
    #[OA\Property(
        type: 'string',
        example: 'Authentication required.',
        nullable: false,
    )]
    public string $title;

    #[OA\Property(
        type: 'integer',
        example: 401,
        nullable: false,
    )]
    public int $status;

    #[OA\Property(
        type: 'string',
        example: 'The provided API token is invalid.',
        nullable: false,
    )]
    public string $detail;
}
