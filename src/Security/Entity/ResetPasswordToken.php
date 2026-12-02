<?php

declare(strict_types=1);

namespace Security\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use SensitiveParameter;
use Security\Repository\ResetPasswordTokenRepository;

/**
 * Only the SHA-256 hash of the token is stored, so a leaked database does not allow resetting passwords.
 */
#[ORM\Entity(repositoryClass: ResetPasswordTokenRepository::class)]
#[ORM\Table(name: 'reset_password_token')]
class ResetPasswordToken
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer', nullable: false)]
    private int $id;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(name: 'token_hash', type: 'string', length: 64, unique: true, nullable: false)]
    private string $tokenHash;

    #[ORM\Column(name: 'is_valid', type: 'boolean', nullable: false)]
    private bool $isValid;

    #[ORM\Column(name: 'expiry_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    private DateTimeImmutable $expiryAt;

    #[ORM\Column(name: 'created_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: Types::DATETIME_IMMUTABLE, nullable: false)]
    private DateTimeImmutable $updatedAt;

    public function getId(): int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getTokenHash(): string
    {
        return $this->tokenHash;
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
        User $user,
        #[SensitiveParameter] string $plainToken,
        DateTimeImmutable $expiryAt,
    ): self {
        $resetPasswordToken = new self();
        $resetPasswordToken->user = $user;
        $resetPasswordToken->tokenHash = self::hash($plainToken);
        $resetPasswordToken->isValid = true;
        $resetPasswordToken->expiryAt = $expiryAt;
        $resetPasswordToken->createdAt = new DateTimeImmutable();
        $resetPasswordToken->updatedAt = new DateTimeImmutable();

        return $resetPasswordToken;
    }

    /**
     * A fast hash is sufficient (and allows an indexed lookup) because the token is long and random.
     */
    public static function hash(#[SensitiveParameter] string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public function isValidAndNotExpired(): bool
    {
        return $this->isValid && $this->expiryAt > new DateTimeImmutable();
    }
}
