<?php

declare(strict_types=1);

namespace Tests\Functional\Computer;

use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Tests\Common\Fixtures;
use Computer\Repository\SeasonRepository;
use Computer\Service\GameSimulation\SimulateRaceService;
use RuntimeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class GameControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;
    private SeasonRepository $seasonRepository;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
        $this->seasonRepository = self::getContainer()->get(SeasonRepository::class);
    }

    #[Test]
    public function canStartNewSeason(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // and given
        $team = $this->fixtures->aTeamWithName('Ferrari');
        $driver = $this->fixtures->aDriver("Robert", "Kubica", $team, 88);

        // when
        $this->client->request('POST', '/game/season/start', ['driverId' => $driver->getId()]);
        self::assertResponseRedirects('/home');

        // then (User will be redirected back to index page)
        self::assertEquals(302, $this->client->getResponse()->getStatusCode());

        // and then (User season is created in the database)
        $dbSeason = $this->seasonRepository->findOneBy([]);
        self::assertEquals($dbSeason->getUser()->getId(), $user->getId());
        self::assertEquals($dbSeason->getDriverId(), $driver->getId());
        self::assertFalse($dbSeason->getCompleted());
    }

    #[Test]
    public function willStartingNewSeasonForATeamWithoutDriversBeHandled(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // and given
        $team = $this->fixtures->aTeam();

        // when
        $this->client->request('POST', '/game/season/start', ['teamId' => $team->getId()]);

        // then (User will be redirected back to index page)
        self::assertEquals(302, $this->client->getResponse()->getStatusCode());
        self::assertResponseRedirects('/home');

        // and then (User season was not created and is not in the database)
        self::assertEquals(0, $this->seasonRepository->count());

        // and then (a Flash message is set)
        $errorFlashBags = $this->client->getRequest()->getSession()->getFlashBag()->get('error');
        self::assertCount(1, $errorFlashBags);
        self::assertEquals('Ten zespół nie posiada kierowców. Wybierz inny zespół.', $errorFlashBags[0]);
    }

    #[Test]
    public function canEndSeason(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // and given
        $team = $this->fixtures->aTeam();
        $driver = $this->fixtures->aDriver("Robert", "Kubica", $team, 88);
        $this->fixtures->aSeason($user, $driver);

        // when
        $this->client->request('POST', '/game/season/end');

        // then
        self::assertEquals(302, $this->client->getResponse()->getStatusCode());
        self::assertResponseRedirects('/home');

        // and then (Season is ended)
        $season = $this->seasonRepository->findOneBy(['user' => $user->getId()]);
        self::assertTrue($season->getCompleted());
        self::assertNotNull($season->getCompletedAt());
    }

    #[Test]
    public function willHandleEndSeasonRequestWhenThereIsNoSeason(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // when
        $this->client->request('POST', '/game/season/end');

        // then
        self::assertEquals(302, $this->client->getResponse()->getStatusCode());
        self::assertResponseRedirects('/home');

        // and then
        $errorFlashBags = $this->client->getRequest()->getSession()->getFlashBag()->get('error');
        self::assertCount(1, $errorFlashBags);
        self::assertEquals('Nie możesz zakończyć sezonu, bez jego rozpoczęcia.', $errorFlashBags[0]);
    }

    #[Test]
    public function checkIfSeasonMustBeStartedToSimulateRace(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // when
        $this->client->request('POST', '/game/simulate/race');

        // then
        self::assertEquals(302, $this->client->getResponse()->getStatusCode());

        // and then
        $errorFlashBags = $this->client->getRequest()->getSession()->getFlashBag()->get('error');
        self::assertCount(1, $errorFlashBags);
        self::assertEquals('Nie możesz symulować wyścigu, bez rozpoczęcia sezonu.', $errorFlashBags[0]);
    }

    #[Test]
    public function checkIfSimulatingARaceForFinishedSeasonWillEndTheSeason(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // and given
        $team = $this->fixtures->aTeam();
        $driver = $this->fixtures->aDriver("Robert", "Kubica", $team, 88);
        $this->fixtures->aSeason($user, $driver);

        // when
        $this->client->request('POST', '/game/simulate/race');

        // then
        self::assertEquals(302, $this->client->getResponse()->getStatusCode());

        // and then
        $expectedMessage = 'Wystąpił problem z rozegraniem wyścigu, ze względu bezpieczeństwa danych twój 
            sezon został zakończony.';
        $expectedMessage = str_replace(["\r\n", "\n", "\r"], '', $expectedMessage);
        $expectedMessage = rtrim($expectedMessage);
        $expectedMessage = preg_replace('/\s+/', ' ', $expectedMessage);
        $errorFlashBags = $this->client->getRequest()->getSession()->getFlashBag()->get('error');
        self::assertCount(1, $errorFlashBags);
        self::assertEquals($expectedMessage, $errorFlashBags[0]);
    }

    #[Test]
    public function userSeesErrorMessageWhenRaceSimulationFails(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // and given
        $team = $this->fixtures->aTeam();
        $driver = $this->fixtures->aDriver("Robert", "Kubica", $team, 88);
        $this->fixtures->aSeason($user, $driver);
        $this->fixtures->aTrack('Monaco Grand Prix', 'Monaco', 'monaco.png');

        // and given (simulation fails)
        $simulateRaceService = $this->createStub(SimulateRaceService::class);
        $simulateRaceService->method('simulateRace')->willThrowException(new RuntimeException());
        self::getContainer()->set(SimulateRaceService::class, $simulateRaceService);

        // when
        $this->client->request('POST', '/game/simulate/race');

        // then
        self::assertResponseRedirects('/home');

        // and then
        $errorFlashBags = $this->client->getRequest()->getSession()->getFlashBag()->get('error');
        self::assertSame(['Nie udało się rozegrać wyścigu. Spróbuj ponownie.'], $errorFlashBags);
    }

    #[Test]
    public function doubleClickOnSimulateRaceShowsNoError(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->client->loginUser($user);

        // and given
        $team = $this->fixtures->aTeam();
        $driver = $this->fixtures->aDriver("Robert", "Kubica", $team, 88);
        $this->fixtures->aSeason($user, $driver);
        $this->fixtures->aTrack('Monaco Grand Prix', 'Monaco', 'monaco.png');

        // and given (a parallel request already simulated this race)
        $simulateRaceService = $this->createStub(SimulateRaceService::class);
        $simulateRaceService->method('simulateRace')->willThrowException(
            new UniqueConstraintViolationException($this->createStub(DriverException::class), null),
        );
        self::getContainer()->set(SimulateRaceService::class, $simulateRaceService);

        // when
        $this->client->request('POST', '/game/simulate/race');

        // then
        self::assertResponseRedirects('/home');
        self::assertSame([], $this->client->getRequest()->getSession()->getFlashBag()->get('error'));
    }

    #[DataProvider('provideUrls')]
    public function testPagesInCaseOfUnloggedUser(string $url): void
    {
        $this->client->request('GET', $url);

        $this->assertEquals(302, $this->client->getResponse()->getStatusCode());
    }

    public static function provideUrls(): array
    {
        return [
            ['/game/season/start'],
            ['/game/season/end'],
            ['/game/simulate/race']
        ];
    }
}
