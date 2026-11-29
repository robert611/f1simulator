<?php

declare(strict_types=1);

namespace Tests\Unit\OutgoingApi\ContentNegotiation;

use OutgoingApi\ContentNegotiation\ApiFormat;
use OutgoingApi\ContentNegotiation\ContentNegotiator;
use OutgoingApi\ContentNegotiation\NegotiatedFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ContentNegotiatorTest extends TestCase
{
    #[Test]
    #[DataProvider('acceptableHeaders')]
    public function it_negotiates_format(
        ?string $acceptHeader,
        ApiFormat $expectedFormat,
        string $expectedMimeType,
    ): void {
        // given
        $negotiator = new ContentNegotiator();

        // when
        $format = $negotiator->negotiate($acceptHeader);

        // then
        self::assertEquals(new NegotiatedFormat($expectedFormat, $expectedMimeType), $format);
    }

    #[Test]
    #[DataProvider('notAcceptableHeaders')]
    public function it_returns_null_when_no_supported_format_is_acceptable(string $acceptHeader): void
    {
        // given
        $negotiator = new ContentNegotiator();

        // when
        $format = $negotiator->negotiate($acceptHeader);

        // then
        self::assertNull($format);
    }

    public static function acceptableHeaders(): iterable
    {
        // JSON
        yield 'missing header' => [null, ApiFormat::Json, 'application/json'];
        yield 'empty header' => ['', ApiFormat::Json, 'application/json'];
        yield 'exact json media type' => ['application/json', ApiFormat::Json, 'application/json'];
        yield 'case insensitive media type' => ['Application/JSON', ApiFormat::Json, 'application/json'];
        yield 'any media type' => ['*/*', ApiFormat::Json, 'application/json'];
        yield 'any application subtype' => ['application/*', ApiFormat::Json, 'application/json'];
        yield 'unsupported type with json fallback' => [
            'text/html, application/json;q=0.5',
            ApiFormat::Json,
            'application/json',
        ];
        yield 'excluded xml, wildcard allowed' => [
            'application/xml;q=0, text/xml;q=0, */*',
            ApiFormat::Json,
            'application/json',
        ];
        yield 'equal quality uses server preference' => [
            'application/xml, application/json',
            ApiFormat::Json,
            'application/json',
        ];
        yield 'json with higher quality' => [
            'application/xml;q=0.5, application/json',
            ApiFormat::Json,
            'application/json',
        ];

        // XML
        yield 'exact xml media type' => ['application/xml', ApiFormat::Xml, 'application/xml'];
        yield 'text xml media type' => ['text/xml', ApiFormat::Xml, 'text/xml'];
        yield 'any text subtype' => ['text/*', ApiFormat::Xml, 'text/xml'];
        yield 'text xml with higher quality' => ['application/xml;q=0.5, text/xml', ApiFormat::Xml, 'text/xml'];
        yield 'equal quality xml uses server preference' => [
            'text/xml, application/xml',
            ApiFormat::Xml,
            'application/xml',
        ];
        yield 'xml with higher quality' => [
            'application/json;q=0.5, application/xml',
            ApiFormat::Xml,
            'application/xml',
        ];
        yield 'excluded json, wildcard allowed' => ['application/json;q=0, */*', ApiFormat::Xml, 'application/xml'];
        yield 'browser default' => [
            'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            ApiFormat::Xml,
            'application/xml',
        ];
    }

    public static function notAcceptableHeaders(): iterable
    {
        yield 'unsupported media type' => ['text/html'];
        yield 'unsupported type family' => ['image/*'];
        yield 'explicitly excluded formats' => ['application/json;q=0, application/xml;q=0, text/xml;q=0'];
        yield 'more specific exclusions win over wildcard' => [
            '*/*, application/json;q=0, application/xml;q=0, text/xml;q=0',
        ];
    }
}
