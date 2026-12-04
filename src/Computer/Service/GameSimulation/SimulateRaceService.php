<?php

declare(strict_types=1);

namespace Computer\Service\GameSimulation;

use Computer\Entity\Qualification;
use Computer\Entity\Race;
use Computer\Entity\RaceResult;
use Computer\Entity\Season;
use Computer\Model\GameSimulation\QualificationResultsCollection;
use Computer\Service\SeasonClassifications;
use Doctrine\ORM\EntityManagerInterface;
use Domain\Contract\GameSimulation\CouponsGenerator;
use Domain\DomainFacadeInterface;

class SimulateRaceService
{
    public function __construct(
        private readonly SimulateQualifications $simulateQualifications,
        private readonly CouponsGenerator $couponsGenerator,
        private readonly SeasonClassifications $seasonClassifications,
        private readonly EntityManagerInterface $entityManager,
        private readonly DomainFacadeInterface $domainFacade,
    ) {
    }

    public function simulateRace(Season $season): void
    {
        // All-or-nothing: a failure must not leave a race without results, which would skip a track
        $this->entityManager->wrapInTransaction(function () use ($season): void {
            /** @var ?Race $lastRace */
            $lastRace = $season->getRaces()->last();

            if ($lastRace) {
                $track = $this->domainFacade->getNextTrack($lastRace->getTrackId());
            } else {
                $track = $this->domainFacade->getFirstTrack();
            }

            $race = Race::create($track->getId(), $season);
            $season->addRace($race);

            $this->entityManager->persist($race);
            $this->entityManager->flush();

            $qualificationResultsCollection = $this->simulateQualifications->getQualificationsResults();

            $raceResults = $this->getRaceResults($qualificationResultsCollection);

            /* Save qualification results in a database */
            foreach ($qualificationResultsCollection->getQualificationResults() as $qualificationResult) {
                $qualification = Qualification::create(
                    $qualificationResult->getDriver()->getId(),
                    $race,
                    $qualificationResult->getPosition(),
                );
                $race->addQualification($qualification);

                $this->entityManager->persist($qualification);
            }

            /* Save race results in a database */
            foreach ($raceResults as $position => $driverId) {
                $raceResult = RaceResult::create($position, $race, $driverId);
                $race->addRaceResult($raceResult);

                $this->entityManager->persist($raceResult);
            }

            $this->entityManager->flush();

            $this->saveDriversPositionsInGeneralClassifications($season);
        });
    }

    public function getRaceResults(QualificationResultsCollection $qualificationResults): array
    {
        $drivers = $this->domainFacade->getAllDrivers();

        $results = [];

        $coupons = $this->couponsGenerator->generateCoupons($qualificationResults->toPlainArray());

        for ($position = 1; $position <= count($drivers); $position++) {
            do {
                $driverId = $coupons[rand(0, count($coupons) - 1)];
            } while (in_array($driverId, $results));

            $results[$position] = $driverId;
        }

        return $results;
    }

    public function saveDriversPositionsInGeneralClassifications(Season $season): void
    {
        $classification = $this->seasonClassifications->getDriversClassification($season);

        // Nazewnictwo wskazuje na wyniki pojedynczego wyścigu ze względu na współdzielenie DTO
        // pomiędzy różnymi rodzajami wyników
        foreach ($classification->getDriversRaceResults() as $raceResult) {
            if ($season->getDriverId() === $raceResult->getDriver()->getId()) {
                $season->updatePosition($raceResult->getPosition());
                $this->entityManager->flush();
            }
        }
    }
}
