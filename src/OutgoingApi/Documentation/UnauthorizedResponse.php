<?php

declare(strict_types=1);

namespace OutgoingApi\Documentation;

use Attribute;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

#[Attribute(Attribute::TARGET_METHOD)]
final class UnauthorizedResponse extends OA\Response
{
    public function __construct()
    {
        parent::__construct(
            response: 401,
            description: 'Authentication failed.',
            content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: new Model(type: UnauthorizedDocumentation::class)),
            ),
        );
    }
}
