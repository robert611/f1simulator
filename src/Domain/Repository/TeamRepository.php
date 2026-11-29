<?php

namespace Domain\Repository;

use Domain\Entity\Driver;
use Domain\Entity\Team;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method Team|null find($id, $lockMode = null, $lockVersion = null)
 * @method Team|null findOneBy(array $criteria, array $orderBy = null)
 * @method Team[]    findAll()
 * @method Team[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class TeamRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Team::class);
    }

    /**
     * @param int[] $driversIds
     *
     * @return Team[]
     */
    public function getTeamsByDriversIds(array $driversIds): array
    {
        return $this->createQueryBuilder('t')
            ->select('t')
            ->addSelect('td')
            ->innerJoin(Driver::class, 'd', 'WITH', 'd.team = t.id')
            ->leftJoin('t.drivers', 'td')
            ->where('d.id in (:driversIds)')
            ->setParameter('driversIds', $driversIds)
            ->orderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Team[]
     */
    public function getTeamsWithDrivers(): array
    {
        return $this->createQueryBuilder('t')
            ->select('t')
            ->addSelect('d')
            ->leftJoin('t.drivers', 'd')
            ->orderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function getTeamWithDrivers(int $teamId): ?Team
    {
        return $this->createQueryBuilder('t')
            ->select('t')
            ->addSelect('d')
            ->leftJoin('t.drivers', 'd')
            ->where('t.id = :teamId')
            ->setParameter('teamId', $teamId)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
