<?php

declare(strict_types=1);

namespace OutgoingApi\ContentNegotiation;

final readonly class NegotiatedFormat
{
    /**
     * @param string $mimeType the media type of the format that matched the "Accept" header, e.g. "text/xml"
     */
    public function __construct(
        public ApiFormat $format,
        public string $mimeType,
    ) {
    }
}
