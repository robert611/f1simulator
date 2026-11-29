<?php

declare(strict_types=1);

namespace Tests\Integration\Domain;

use Doctrine\ORM\EntityManagerInterface;
use Domain\DomainFacadeInterface;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bridge\Doctrine\Middleware\Debug\DebugDataHolder;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tests\Common\Fixtures;

final class DomainFacadeQueriesTest extends KernelTestCase
{
    private DomainFacadeInterface $domainFacade;
    private EntityManagerInterface $entityManager;
    private DebugDataHolder $debugDataHolder;
    private Fixtures $fixtures;

    protected function setUp(): void
    {
        $this->domainFacade = self::getContainer()->get(DomainFacadeInterface::class);
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $this->debugDataHolder = self::getContainer()->get('doctrine.debug_data_holder');
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function get_all_drivers_loads_team_drivers_in_one_query(): void
    {
        // given
        $ferrari = $this->fixtures->aTeamWithName('Ferrari');
        $mcLaren = $this->fixtures->aTeamWithName('McLaren');
        $this->fixtures->aDriver('Charles', 'Leclerc', $ferrari, 16);
        $this->fixtures->aDriver('Lewis', 'Hamilton', $ferrari, 44);
        $this->fixtures->aDriver('Lando', 'Norris', $mcLaren, 4);
        $this->fixtures->aDriver('Oscar', 'Piastri', $mcLaren, 81);

        // and given
        $this->startCountingQueries();

        // when
        $drivers = $this->domainFacade->getAllDrivers();

        // then
        self::assertCount(4, $drivers);
        self::assertCount(2, $drivers[0]->getTeam()->getDrivers());
        self::assertCount(2, $drivers[2]->getTeam()->getDrivers());
        self::assertSame(1, $this->queriesCount());
    }

    #[Test]
    public function get_drivers_by_ids_loads_team_drivers_in_one_query(): void
    {
        // given
        $ferrari = $this->fixtures->aTeamWithName('Ferrari');
        $mcLaren = $this->fixtures->aTeamWithName('McLaren');
        $leclerc = $this->fixtures->aDriver('Charles', 'Leclerc', $ferrari, 16);
        $this->fixtures->aDriver('Lewis', 'Hamilton', $ferrari, 44);
        $norris = $this->fixtures->aDriver('Lando', 'Norris', $mcLaren, 4);
        $this->fixtures->aDriver('Oscar', 'Piastri', $mcLaren, 81);

        // and given
        $this->startCountingQueries();

        // when
        $drivers = $this->domainFacade->getDriversByIds([$leclerc->getId(), $norris->getId()]);

        // then
        self::assertCount(2, $drivers);
        self::assertCount(2, $drivers[0]->getTeam()->getDrivers());
        self::assertCount(2, $drivers[1]->getTeam()->getDrivers());
        self::assertSame(1, $this->queriesCount());
    }

    #[Test]
    public function get_driver_by_id_loads_team_drivers_in_one_query(): void
    {
        // given
        $ferrari = $this->fixtures->aTeamWithName('Ferrari');
        $leclerc = $this->fixtures->aDriver('Charles', 'Leclerc', $ferrari, 16);
        $this->fixtures->aDriver('Lewis', 'Hamilton', $ferrari, 44);

        // and given
        $this->startCountingQueries();

        // when
        $driver = $this->domainFacade->getDriverById($leclerc->getId());

        // then
        self::assertCount(2, $driver->getTeam()->getDrivers());
        self::assertSame(1, $this->queriesCount());
    }

    #[Test]
    public function get_team_by_id_loads_team_drivers_in_one_query(): void
    {
        // given
        $ferrari = $this->fixtures->aTeamWithName('Ferrari');
        $this->fixtures->aDriver('Charles', 'Leclerc', $ferrari, 16);
        $this->fixtures->aDriver('Lewis', 'Hamilton', $ferrari, 44);

        // and given
        $this->startCountingQueries();

        // when
        $team = $this->domainFacade->getTeamById($ferrari->getId());

        // then
        self::assertCount(2, $team->getDrivers());
        self::assertSame(1, $this->queriesCount());
    }

    #[Test]
    public function get_teams_by_drivers_ids_loads_all_team_drivers_in_one_query(): void
    {
        // given
        $ferrari = $this->fixtures->aTeamWithName('Ferrari');
        $mcLaren = $this->fixtures->aTeamWithName('McLaren');
        $leclerc = $this->fixtures->aDriver('Charles', 'Leclerc', $ferrari, 16);
        $this->fixtures->aDriver('Lewis', 'Hamilton', $ferrari, 44);
        $norris = $this->fixtures->aDriver('Lando', 'Norris', $mcLaren, 4);
        $this->fixtures->aDriver('Oscar', 'Piastri', $mcLaren, 81);

        // and given
        $this->startCountingQueries();

        // when
        $teams = $this->domainFacade->getTeamsByDriversIds([$leclerc->getId(), $norris->getId()]);

        // then
        self::assertCount(2, $teams);
        self::assertCount(2, $teams[0]->getDrivers());
        self::assertCount(2, $teams[1]->getDrivers());
        self::assertSame(1, $this->queriesCount());
    }

    private function startCountingQueries(): void
    {
        // Forget entities created by fixtures, so the facade has to load everything from the database.
        $this->entityManager->clear();
        $this->debugDataHolder->reset();
    }

    private function queriesCount(): int
    {
        return count($this->debugDataHolder->getData()['default']);
    }
}
