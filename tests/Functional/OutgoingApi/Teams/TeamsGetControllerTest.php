<?php

declare(strict_types=1);

namespace Tests\Functional\OutgoingApi\Teams;

use PHPUnit\Framework\Attributes\Test;
use Shared\Service\TokenGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Common\Fixtures;

final class TeamsGetControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function it_returns_single_team(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $team = $this->fixtures->aTeamWithName('Ferrari');

        // when
        $this->client->request(method: 'GET', uri: "/api/teams/{$team->getId()}", server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        // and then
        self::assertEquals(
            [
                'id' => $team->getId(),
                'name' => 'Ferrari',
                'picture' => 'Ferrari.png',
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }

    #[Test]
    public function it_returns_single_team_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $team = $this->fixtures->aTeamWithName('McLaren');

        // when
        $this->client->request(method: 'GET', uri: "/api/teams/{$team->getId()}", server: [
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
            <team>
                <id>{$team->getId()}</id>
                <name>McLaren</name>
                <picture>McLaren.png</picture>
            </team>
            XML,
            $this->client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function not_existent_team_will_return_404(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/teams/10000000', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        // and then
        self::assertEquals(
            [
                'title' => 'Team not found',
                'status' => Response::HTTP_NOT_FOUND,
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }
}
