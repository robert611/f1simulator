<?php

declare(strict_types=1);

namespace Tests\Functional\OutgoingApi\Teams;

use PHPUnit\Framework\Attributes\Test;
use Shared\Service\TokenGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Tests\Common\Fixtures;

final class TeamsListControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function it_returns_teams_list(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $teamFerrari = $this->fixtures->aTeamWithName('Ferrari');
        $teamMcLaren = $this->fixtures->aTeamWithName('McLaren');

        // when
        $this->client->request(method: 'GET', uri: '/api/teams', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        // and then
        self::assertEquals([
            [
                'id' => $teamFerrari->getId(),
                'name' => 'Ferrari',
                'picture' => 'Ferrari.png',
            ],
            [
                'id' => $teamMcLaren->getId(),
                'name' => 'McLaren',
                'picture' => 'McLaren.png',
            ],
        ], json_decode($this->client->getResponse()->getContent(), true));
    }

    #[Test]
    public function it_returns_teams_list_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $teamFerrari = $this->fixtures->aTeamWithName('Ferrari');
        $teamMcLaren = $this->fixtures->aTeamWithName('McLaren');

        // when
        $this->client->request(method: 'GET', uri: '/api/teams', server: [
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
            <teams>
                <team>
                    <id>{$teamFerrari->getId()}</id>
                    <name>Ferrari</name>
                    <picture>Ferrari.png</picture>
                </team>
                <team>
                    <id>{$teamMcLaren->getId()}</id>
                    <name>McLaren</name>
                    <picture>McLaren.png</picture>
                </team>
            </teams>
            XML,
            $this->client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function it_returns_empty_teams_list_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/teams', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/xml',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertXmlStringEqualsXmlString(
            '<?xml version="1.0" encoding="UTF-8"?><teams/>',
            $this->client->getResponse()->getContent(),
        );
    }
}
