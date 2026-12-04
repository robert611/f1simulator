<?php

declare(strict_types=1);

namespace Tests\Functional\OutgoingApi\Tracks;

use PHPUnit\Framework\Attributes\Test;
use Shared\Service\TokenGenerator;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Tests\Common\Fixtures;

final class TracksListControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function it_returns_tracks_list(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $track1 = $this->fixtures->aTrackWithCoordinates(
            'Monaco Grand Prix',
            'Circuit de Monaco',
            'monaco.png',
            '43.7347',
            '7.4206',
        );
        $track2 = $this->fixtures->aTrackWithCoordinates(
            'Italian Grand Prix',
            'Monza',
            'monza.png',
            '45.6156',
            '9.2811',
        );

        // when
        $this->client->request(method: 'GET', uri: '/api/tracks', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/json',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');

        // and then
        self::assertEquals([
            [
                'id' => $track1->getId(),
                'raceName' => 'Monaco Grand Prix',
                'name' => 'Circuit de Monaco',
                'picture' => 'monaco.png',
                'latitude' => '43.7347',
                'longitude' => '7.4206',
            ],
            [
                'id' => $track2->getId(),
                'raceName' => 'Italian Grand Prix',
                'name' => 'Monza',
                'picture' => 'monza.png',
                'latitude' => '45.6156',
                'longitude' => '9.2811',
            ],
        ], json_decode($this->client->getResponse()->getContent(), true));
    }

    #[Test]
    public function it_returns_tracks_list_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // and given
        $track1 = $this->fixtures->aTrackWithCoordinates(
            'Monaco Grand Prix',
            'Circuit de Monaco',
            'monaco.png',
            '43.7347',
            '7.4206',
        );
        $track2 = $this->fixtures->aTrackWithCoordinates(
            'Italian Grand Prix',
            'Monza',
            'monza.png',
            '45.6156',
            '9.2811',
        );

        // when
        $this->client->request(method: 'GET', uri: '/api/tracks', server: [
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
            <tracks>
                <track>
                    <id>{$track1->getId()}</id>
                    <raceName>Monaco Grand Prix</raceName>
                    <name>Circuit de Monaco</name>
                    <picture>monaco.png</picture>
                    <latitude>43.7347</latitude>
                    <longitude>7.4206</longitude>
                </track>
                <track>
                    <id>{$track2->getId()}</id>
                    <raceName>Italian Grand Prix</raceName>
                    <name>Monza</name>
                    <picture>monza.png</picture>
                    <latitude>45.6156</latitude>
                    <longitude>9.2811</longitude>
                </track>
            </tracks>
            XML,
            $this->client->getResponse()->getContent(),
        );
    }

    #[Test]
    public function it_returns_empty_tracks_list_as_xml(): void
    {
        // given
        $plainToken = TokenGenerator::bin2hex(32);
        $this->fixtures->anApiToken($this->fixtures->aUser(), $plainToken);

        // when
        $this->client->request(method: 'GET', uri: '/api/tracks', server: [
            'HTTP_AUTHORIZATION' => "Bearer $plainToken",
            'HTTP_ACCEPT' => 'application/xml',
        ]);

        // then
        self::assertResponseIsSuccessful();
        self::assertXmlStringEqualsXmlString(
            '<?xml version="1.0" encoding="UTF-8"?><tracks/>',
            $this->client->getResponse()->getContent(),
        );
    }
}
