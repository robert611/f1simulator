<?php

declare(strict_types=1);

namespace Tests\Integration\Multiplayer\Service\GameSimulation;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Multiplayer\Entity\UserSeasonRace;
use Multiplayer\Repository\UserSeasonPlayersRepository;
use Multiplayer\Repository\UserSeasonQualificationsRepository;
use Multiplayer\Repository\UserSeasonRaceRepository;
use Multiplayer\Repository\UserSeasonRaceResultsRepository;
use Multiplayer\Service\GameSimulation\SimulateLeagueRace;
use Multiplayer\Service\LeagueClassifications;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tests\Common\Fixtures;

class SimulateLeagueRaceTest extends KernelTestCase
{
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function it_saves_nothing_when_positions_recalculation_fails(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $team = $this->fixtures->aTeam();
        $driver = $this->fixtures->aDriver('Lewis', 'Hamilton', $team, 44);
        $userSeason = $this->fixtures->aUserSeason(
            secret: 'J783NMS092C',
            maxPlayers: 10,
            owner: $user,
            name: 'Liga szybkich kierowców',
            completed: false,
            started: false,
        );
        $player = $this->fixtures->aUserSeasonPlayer($userSeason, $user, $driver);
        $this->fixtures->aTrack('British Grand Prix', 'Silverstone', 'silverstone.png');
        $playerId = $player->getId();

        // and given (the last step, after race, results and points were flushed, fails)
        $leagueClassifications = $this->createStub(LeagueClassifications::class);
        $leagueClassifications->method('recalculatePlayersPositions')->willThrowException(new RuntimeException());
        $container = self::getContainer();
        $container->set(LeagueClassifications::class, $leagueClassifications);

        // when
        try {
            $container->get(SimulateLeagueRace::class)->simulateRace($userSeason);
            self::fail('Expected simulation to fail');
        } catch (RuntimeException) {
        }

        // then (race, qualifications, results and points were rolled back)
        $seasonRaces = $container->get(UserSeasonRaceRepository::class)->count(['season' => $userSeason->getId()]);
        self::assertSame(0, $seasonRaces);
        self::assertSame(0, $container->get(UserSeasonQualificationsRepository::class)->count());
        self::assertSame(0, $container->get(UserSeasonRaceResultsRepository::class)->count());
        self::assertSame(0, $container->get(UserSeasonPlayersRepository::class)->find($playerId)->getPoints());
    }

    #[Test]
    public function the_same_race_cannot_be_simulated_twice(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $team = $this->fixtures->aTeam();
        $driver = $this->fixtures->aDriver('Lewis', 'Hamilton', $team, 44);
        $userSeason = $this->fixtures->aUserSeason(
            secret: 'J783NMS092C',
            maxPlayers: 10,
            owner: $user,
            name: 'Liga szybkich kierowców',
            completed: false,
            started: false,
        );
        $this->fixtures->aUserSeasonPlayer($userSeason, $user, $driver);
        $track = $this->fixtures->aTrack('British Grand Prix', 'Silverstone', 'silverstone.png');
        $this->fixtures->aTrack('Belgium Grand Prix', 'Spa', 'spa.png');

        // and given (another request, e.g. a double click, already saved the first race,
        // but this request loaded the league before that)
        $container = self::getContainer();
        $entityManager = $container->get(EntityManagerInterface::class);
        $entityManager->persist(UserSeasonRace::create($track->getId(), $userSeason));
        $entityManager->flush();

        // when
        try {
            $container->get(SimulateLeagueRace::class)->simulateRace($userSeason);
            self::fail('Expected the database to reject the same race twice');
        } catch (UniqueConstraintViolationException) {
        }

        // then (only the race of the other request is saved)
        $seasonRaces = $container->get(UserSeasonRaceRepository::class)->count(['season' => $userSeason->getId()]);
        self::assertSame(1, $seasonRaces);
    }
}
