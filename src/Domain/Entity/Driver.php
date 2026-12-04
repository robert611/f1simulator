<?php

declare(strict_types=1);

namespace Domain\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Domain\Repository\DriverRepository;

#[ORM\Entity(repositoryClass: DriverRepository::class)]
#[ORM\Table(name: 'driver')]
class Driver
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer', nullable: false)]
    public int $id;

    #[ORM\Column(name: 'name', type: 'string', length: 255, nullable: false)]
    public string $name;

    #[ORM\Column(name: 'surname', type: 'string', length: 255, nullable: false)]
    public string $surname;

    #[ORM\ManyToOne(targetEntity: Team::class, inversedBy: 'drivers')]
    #[ORM\JoinColumn(name: 'team_id', nullable: false)]
    public Team $team;

    #[ORM\Column(name: 'car_number', type: 'integer', unique: true, nullable: false)]
    public int $carNumber;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    public DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    public DateTimeImmutable $updatedAt;

    public function getId(): int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getSurname(): string
    {
        return $this->surname;
    }

    public function setSurname(string $surname): void
    {
        $this->surname = $surname;
    }

    public function getFullName(): string
    {
        return $this->name . ' ' . $this->surname;
    }

    public function getTeam(): Team
    {
        return $this->team;
    }

    public function setTeam(Team $team): void
    {
        $this->team = $team;
    }

    public function getCarNumber(): int
    {
        return $this->carNumber;
    }

    public function setCarNumber(int $carNumber): void
    {
        $this->carNumber = $carNumber;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function create(string $name, string $surname, Team $team, int $carNumber): self
    {
        $driver = new self();
        $driver->name = $name;
        $driver->surname = $surname;
        $driver->team = $team;
        $driver->carNumber = $carNumber;
        $driver->createdAt = new DateTimeImmutable();
        $driver->updatedAt = new DateTimeImmutable();

        return $driver;
    }

    public function update(string $name, string $surname, Team $team, int $carNumber): void
    {
        $this->name = $name;
        $this->surname = $surname;
        $this->team = $team;
        $this->carNumber = $carNumber;
        $this->updatedAt = new DateTimeImmutable();
    }

    /**
     * @param Driver[] $drivers
     * @param int $teamId
     *
     * @return Driver[]
     */
    public static function getDriversByTeamId(array $drivers, int $teamId): array
    {
         return array_filter($drivers, function (Driver $driver) use ($teamId) {
             return $driver->getTeam()->getId() === $teamId;
         });
    }

    /**
     * @param Driver[] $drivers
     *
     * @return array<array{id: int, name: string, surname: string, carNumber: int}>
     */
    public static function getDriversWithoutDependencies(array $drivers): array
    {
        return array_values(array_map(function (Driver $driver) {
            return [
                'id' => $driver->getId(),
                'name' => $driver->getName(),
                'surname' => $driver->getSurname(),
                'carNumber' => $driver->getCarNumber(),
            ];
        }, $drivers));
    }
}
