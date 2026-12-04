<?php

declare(strict_types=1);

namespace Tests\Functional\OutgoingApi\Health;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\ConnectionException;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class HealthControllerTest extends WebTestCase
{
    #[Test]
    public function it_returns_ok_without_token(): void
    {
        // given
        $client = self::createClient();

        // when
        $client->request(method: 'GET', uri: '/api/health', server: ['HTTP_ACCEPT' => 'application/json']);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame(['status' => 'ok'], json_decode($client->getResponse()->getContent(), true));
    }

    #[Test]
    public function it_returns_ok_as_xml(): void
    {
        // given
        $client = self::createClient();

        // when
        $client->request(method: 'GET', uri: '/api/health', server: ['HTTP_ACCEPT' => 'application/xml']);

        // then
        self::assertResponseIsSuccessful();
        self::assertXmlStringEqualsXmlString(
            '<?xml version="1.0" encoding="UTF-8"?><health><status>ok</status></health>',
            $client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function it_returns_service_unavailable_when_database_is_down(): void
    {
        // given
        $client = self::createClient();
        $connection = $this->createStub(Connection::class);
        $connection->method('executeQuery')->willThrowException($this->createStub(ConnectionException::class));
        self::getContainer()->set(Connection::class, $connection);

        // when
        $client->request(method: 'GET', uri: '/api/health', server: ['HTTP_ACCEPT' => 'application/json']);

        // then
        self::assertResponseStatusCodeSame(503);
        self::assertSame(['status' => 'error'], json_decode($client->getResponse()->getContent(), true));
    }
}
