<?php

declare(strict_types=1);

namespace Tests\Functional\OutgoingApi\Tracks;

use PHPUnit\Framework\Attributes\Test;
use Shared\Service\TokenGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;
use Tests\Common\Fixtures;

final class TracksGetControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function it_returns_single_track(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $track = $this->fixtures->aTrackWithCoordinates(
            'Monaco Grand Prix',
            'Circuit de Monaco',
            'monaco.png',
            '43.7347',
            '7.4206',
        );

        // when
        $this->client->request(method: 'GET', uri: "/api/tracks/{$track->getId()}", server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        // and then
        self::assertEquals(
            [
                'id' => $track->getId(),
                'raceName' => 'Monaco Grand Prix',
                'name' => 'Circuit de Monaco',
                'picture' => 'monaco.png',
                'latitude' => '43.7347',
                'longitude' => '7.4206',
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }

    #[Test]
    public function it_returns_single_track_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $track = $this->fixtures->aTrackWithCoordinates(
            'Italian Grand Prix',
            'Monza',
            'monza.png',
            '45.6156',
            '9.2811',
        );

        // when
        $this->client->request(method: 'GET', uri: "/api/tracks/{$track->getId()}", server: [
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
            <track>
                <id>{$track->getId()}</id>
                <raceName>Italian Grand Prix</raceName>
                <name>Monza</name>
                <picture>monza.png</picture>
                <latitude>45.6156</latitude>
                <longitude>9.2811</longitude>
            </track>
            XML,
            $this->client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function not_existent_track_will_return_404(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/tracks/10000000', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');

        // and then
        self::assertEquals(
            [
                'title' => 'Track not found',
                'status' => Response::HTTP_NOT_FOUND,
            ],
            json_decode($this->client->getResponse()->getContent(), true),
        );
    }
}
