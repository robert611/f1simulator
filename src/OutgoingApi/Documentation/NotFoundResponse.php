<?php

declare(strict_types=1);

namespace OutgoingApi\Documentation;

use Attribute;
use OpenApi\Attributes as OA;

/**
 * 404 response of endpoints returning a single resource, documented in both problem formats.
 */
#[Attribute(Attribute::TARGET_METHOD)]
final class NotFoundResponse extends OA\Response
{
    public function __construct(string $title)
    {
        parent::__construct(
            response: 404,
            description: 'Resource not found.',
            content: [
                new OA\MediaType(
                    mediaType: 'application/problem+json',
                    schema: new OA\Schema(
                        properties: [
                            new OA\Property(property: 'title', type: 'string', example: $title, nullable: false),
                            new OA\Property(property: 'status', type: 'integer', example: 404, nullable: false),
                        ],
                        type: 'object',
                    ),
                ),
                new OA\MediaType(
                    mediaType: 'application/problem+xml',
                    schema: new OA\Schema(
                        properties: [
                            new OA\Property(property: 'title', type: 'string', example: $title),
                            new OA\Property(property: 'status', type: 'integer', example: 404),
                        ],
                        type: 'object',
                        xml: new OA\Xml(name: 'problem', namespace: 'urn:ietf:rfc:7807'),
                    ),
                ),
            ],
        );
    }
}
