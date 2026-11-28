<?php

declare(strict_types=1);

namespace Tests\Functional\OutgoingApi\Drivers;

use PHPUnit\Framework\Attributes\Test;
use Shared\Service\TokenGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Tests\Common\Fixtures;

final class DriversListControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function it_returns_drivers_list(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $teamFerrari = $this->fixtures->aTeamWithName('Ferrari');
        $teamMcLaren = $this->fixtures->aTeamWithName('McLaren');
        $driver1 = $this->fixtures->aDriver('Charles', 'Leclerc', $teamFerrari, 16);
        $driver2 = $this->fixtures->aDriver('Lando', 'Norris', $teamMcLaren, 4);

        // when
        $this->client->request(method: 'GET', uri: '/api/drivers', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        // and then
        self::assertEquals([
            [
                'id' => $driver1->getId(),
                'name' => 'Charles',
                'surname' => 'Leclerc',
                'carNumber' => 16,
                'teamId' => $teamFerrari->getId(),
            ],
            [
                'id' => $driver2->getId(),
                'name' => 'Lando',
                'surname' => 'Norris',
                'carNumber' => 4,
                'teamId' => $teamMcLaren->getId(),
            ],
        ], json_decode($this->client->getResponse()->getContent(), true));
    }

    #[Test]
    public function it_returns_drivers_list_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $teamFerrari = $this->fixtures->aTeamWithName('Ferrari');
        $driver1 = $this->fixtures->aDriver('Charles', 'Leclerc', $teamFerrari, 16);
        $driver2 = $this->fixtures->aDriver('Lewis', 'Hamilton', $teamFerrari, 44);

        // when
        $this->client->request(method: 'GET', uri: '/api/drivers', server: [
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
            <drivers>
                <driver>
                    <id>{$driver1->getId()}</id>
                    <name>Charles</name>
                    <surname>Leclerc</surname>
                    <carNumber>16</carNumber>
                    <teamId>{$teamFerrari->getId()}</teamId>
                </driver>
                <driver>
                    <id>{$driver2->getId()}</id>
                    <name>Lewis</name>
                    <surname>Hamilton</surname>
                    <carNumber>44</carNumber>
                    <teamId>{$teamFerrari->getId()}</teamId>
                </driver>
            </drivers>
            XML,
            $this->client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function it_returns_empty_drivers_list_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/drivers', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/xml',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertXmlStringEqualsXmlString(
            '<?xml version="1.0" encoding="UTF-8"?><drivers/>',
            $this->client->getResponse()->getContent(),
        );
    }
}
