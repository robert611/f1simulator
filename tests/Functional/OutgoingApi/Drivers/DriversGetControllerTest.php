<?php

declare(strict_types=1);

namespace Tests\Functional\OutgoingApi\Drivers;

use PHPUnit\Framework\Attributes\Test;
use Shared\Service\TokenGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Common\Fixtures;

final class DriversGetControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function it_returns_single_driver(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $teamFerrari = $this->fixtures->aTeamWithName('Ferrari');
        $driver = $this->fixtures->aDriver('Charles', 'Leclerc', $teamFerrari, 16);

        // when
        $this->client->request(method: 'GET', uri: "/api/drivers/{$driver->getId()}", server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        // and then
        self::assertEquals(
            [
                'id' => $driver->getId(),
                'name' => 'Charles',
                'surname' => 'Leclerc',
                'carNumber' => 16,
                'teamId' => $teamFerrari->getId(),
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }

    #[Test]
    public function it_returns_single_driver_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $teamMcLaren = $this->fixtures->aTeamWithName('McLaren');
        $driver = $this->fixtures->aDriver('Lando', 'Norris', $teamMcLaren, 4);

        // when
        $this->client->request(method: 'GET', uri: "/api/drivers/{$driver->getId()}", server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/xml',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/xml');

        // and then
        self::assertXmlStringEqualsXmlString(
            <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <driver>
                <id>{$driver->getId()}</id>
                <name>Lando</name>
                <surname>Norris</surname>
                <carNumber>4</carNumber>
                <teamId>{$teamMcLaren->getId()}</teamId>
            </driver>
            XML,
            $this->client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function not_existent_driver_will_return_404(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/drivers/10000000', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        // and then
        self::assertEquals(
            [
                'title' => 'Driver not found',
                'status' => Response::HTTP_NOT_FOUND,
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }

    #[Test]
    public function non_numeric_driver_id_will_return_404(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/drivers/abc', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        // and then
        self::assertEquals(
            [
                'title' => 'Not Found',
                'status' => Response::HTTP_NOT_FOUND,
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }

    #[Test]
    public function non_numeric_driver_id_will_return_404_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/drivers/1.5', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/xml',
        ]);

        // then
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+xml');

        // and then
        self::assertXmlStringEqualsXmlString(
            <<<XML
            <?xml version="1.0" encoding="UTF-8"?>
            <problem xmlns="urn:ietf:rfc:7807">
                <title>Not Found</title>
                <status>404</status>
            </problem>
            XML,
            $this->client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function driver_id_exceeding_integer_range_will_return_404(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/drivers/99999999999999999999', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        // and then
        self::assertEquals(
            [
                'title' => 'Not Found',
                'status' => Response::HTTP_NOT_FOUND,
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }
}
