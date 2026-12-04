<?php

declare(strict_types=1);

namespace Tests\Integration\Security\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Events;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Security\Entity\UserConfirmationToken;
use Security\Repository\UserConfirmationTokenRepository;
use Security\Service\UserConfirmationService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tests\Common\Fixtures;

final class UserConfirmationServiceTest extends KernelTestCase
{
    private UserConfirmationService $userConfirmationService;
    private Fixtures $fixtures;

    protected function setUp(): void
    {
        $this->userConfirmationService = self::getContainer()->get(UserConfirmationService::class);
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function user_is_allowed_to_resend_email_without_previous_tokens(): void
    {
        // given
        $user = $this->fixtures->aUser();

        // when
        $result = $this->userConfirmationService->isUserAllowedToResendEmail($user->getId());

        // then
        self::assertTrue($result);
    }

    #[Test]
    public function user_is_allowed_to_resend_email_after_two_minutes(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $token = $this->fixtures->aUserConfirmationToken(
            $user,
            'test-token-123',
            new DateTimeImmutable('+1 hour'),
        );
        $token->overwriteCreatedAt(new DateTimeImmutable('-2 minutes'));

        // when
        $result = $this->userConfirmationService->isUserAllowedToResendEmail($user->getId());

        // then
        self::assertTrue($result);
    }

    #[Test]
    public function user_cannot_resend_email_within_one_minute(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->fixtures->aUserConfirmationToken(
            $user,
            'test-token-456',
            new DateTimeImmutable('+1 hour'),
        );

        // when
        $result = $this->userConfirmationService->isUserAllowedToResendEmail($user->getId());

        // then
        self::assertFalse($result);
    }

    #[Test]
    public function old_link_stays_valid_when_new_link_cannot_be_saved(): void
    {
        // given
        $user = $this->fixtures->aUser();
        $this->fixtures->aUserConfirmationToken($user, 'old-token', new DateTimeImmutable('+1 hour'));

        // and given (saving the new link fails, after the old links were invalidated)
        $container = self::getContainer();
        $container->get(EntityManagerInterface::class)->getEventManager()->addEventListener(
            Events::prePersist,
            new class () {
                public function prePersist(PrePersistEventArgs $args): void
                {
                    if ($args->getObject() instanceof UserConfirmationToken) {
                        throw new RuntimeException();
                    }
                }
            },
        );

        // when
        try {
            $this->userConfirmationService->sendConfirmationEmail($user->getId());
            self::fail('Expected sending confirmation email to fail');
        } catch (RuntimeException) {
        }

        // then (the old link still works and no email with a broken link was sent)
        $container->get(EntityManagerInterface::class)->clear(); // read the database, not Doctrine's memory
        $oldToken = $container->get(UserConfirmationTokenRepository::class)->findOneBy(['token' => 'old-token']);
        self::assertTrue($oldToken->isValid());
        self::assertCount(0, $container->get('messenger.transport.async')->getSent());
    }
}
