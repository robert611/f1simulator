<?php

declare(strict_types=1);

namespace Domain\Entity;

use DateTimeImmutable;
use Domain\Repository\TeamRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TeamRepository::class)]
#[ORM\Table(name: 'team')]
class Team
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer', nullable: false)]
    public int $id;

    #[ORM\Column(name: 'name', type: 'string', length: 64, nullable: false)]
    public string $name;

    #[ORM\Column(name: 'picture', type: 'string', length: 64, nullable: false)]
    public string $picture;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    public DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    public DateTimeImmutable $updatedAt;

    #[ORM\OneToMany(targetEntity: Driver::class, mappedBy: 'team', orphanRemoval: true)]
    public Collection $drivers;

    public function __construct()
    {
        $this->drivers = new ArrayCollection();
    }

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

    public function getPicture(): string
    {
        return $this->picture;
    }

    public function setPicture(string $picture): void
    {
        $this->picture = $picture;
    }

    /**
     * @return Collection<Driver>
     */
    public function getDrivers(): Collection
    {
        return $this->drivers;
    }

    public function addDriver(Driver $driver): void
    {
        if (!$this->drivers->contains($driver)) {
            $this->drivers[] = $driver;
            $driver->setTeam($this);
        }
    }

    public function removeDriver(Driver $driver): void
    {
        if ($this->drivers->contains($driver)) {
            $this->drivers->removeElement($driver);
        }
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function create(string $name, string $picture): self
    {
        $team = new self();
        $team->name = $name;
        $team->picture = $picture;
        $team->createdAt = new DateTimeImmutable();
        $team->updatedAt = new DateTimeImmutable();

        return $team;
    }

    public function getHighResolutionPicture(): string
    {
        return 'high_resolution/' . str_replace('png', 'avif', $this->picture);
    }
}
