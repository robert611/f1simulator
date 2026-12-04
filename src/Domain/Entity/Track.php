<?php

declare(strict_types=1);

namespace Domain\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Domain\Repository\TrackRepository;

#[ORM\Entity(repositoryClass: TrackRepository::class)]
#[ORM\Table(name: 'track')]
class Track
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(name: 'id', type: 'integer', nullable: false)]
    private int $id;

    #[ORM\Column(name: 'race_name', type: 'string', length: 255, nullable: false)]
    private string $raceName;

    #[ORM\Column(name: 'name', type: 'string', length: 255, nullable: false)]
    private string $name;

    #[ORM\Column(name: 'picture', type: 'string', length: 255, nullable: false)]
    private string $picture;

    #[ORM\Column(name: 'latitude', type: 'string', length: 64, nullable: false)]
    private string $latitude;

    #[ORM\Column(name: 'longitude', type: 'string', length: 64, nullable: false)]
    private string $longitude;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    private DateTimeImmutable $updatedAt;

    public function getId(): int
    {
        return $this->id;
    }

    public function getRaceName(): string
    {
        return $this->raceName;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getPicture(): string
    {
        return $this->picture;
    }

    public function getLatitude(): string
    {
        return $this->latitude;
    }

    public function getLongitude(): string
    {
        return $this->longitude;
    }

    public function getCreatedAt(): DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public static function create(
        string $raceName,
        string $name,
        string $picture,
        string $latitude,
        string $longitude,
    ): self {
        $track = new self();
        $track->raceName = $raceName;
        $track->name = $name;
        $track->picture = $picture;
        $track->latitude = $latitude;
        $track->longitude = $longitude;
        $track->createdAt = new DateTimeImmutable();
        $track->updatedAt = new DateTimeImmutable();

        return $track;
    }

    public function update(string $raceName, string $name, ?string $picture, string $latitude, string $longitude): void
    {
        $this->raceName = $raceName;
        $this->name = $name;

        if ($picture) {
            $this->picture = $picture;
        }

        $this->latitude = $latitude;
        $this->longitude = $longitude;
        $this->updatedAt = new DateTimeImmutable();
    }
}
