<?php

declare(strict_types=1);

namespace Security\Repository;

use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use SensitiveParameter;
use Security\Entity\ResetPasswordToken;

/**
 * @extends ServiceEntityRepository<ResetPasswordToken>
 */
class ResetPasswordTokenRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ResetPasswordToken::class);
    }

    public function findOneByPlainToken(#[SensitiveParameter] string $plainToken): ?ResetPasswordToken
    {
        return $this->findOneBy(['tokenHash' => ResetPasswordToken::hash($plainToken)]);
    }

    public function findLastTokenForUser(int $userId): ?ResetPasswordToken
    {
        return $this->findOneBy(['user' => $userId], ['createdAt' => 'DESC']);
    }

    public function invalidateUserTokens(int $userId): void
    {
        $this->createQueryBuilder('t')
            ->update()
            ->set('t.isValid', 'false')
            ->set('t.updatedAt', ':now')
            ->where('t.user = :userId')
            ->setParameter('now', new DateTimeImmutable())
            ->setParameter('userId', $userId)
            ->getQuery()
            ->execute();
    }
}
