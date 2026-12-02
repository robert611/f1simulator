<?php

declare(strict_types=1);

namespace OutgoingApi\Documentation;

use Attribute;
use OpenApi\Attributes as OA;

/**
 * "id" path parameter of single resource endpoints (Nelmio documents path parameters as strings by default).
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class IdPathParameter extends OA\PathParameter
{
    public function __construct()
    {
        parent::__construct(
            name: 'id',
            required: true,
            schema: new OA\Schema(type: 'integer', minimum: 1),
        );
    }
}
