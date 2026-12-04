<?php

declare(strict_types=1);

namespace Tests\Integration\Security\Service;

use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Security\Repository\ResetPasswordTokenRepository;
use Security\Repository\UserRepository;
use Security\Service\ResetPasswordService;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Tests\Common\Fixtures;

final class ResetPasswordServiceTest extends KernelTestCase
{
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function password_is_not_changed_when_tokens_cannot_be_invalidated(): void
    {
        // given
        $user = $this->fixtures->aCustomUser(username: 'LuckyLuck', email: 'lucky.luck@gmail.com');
        $token = $this->fixtures->aResetPasswordToken($user, 'valid-token', new DateTimeImmutable('+1 hour'));

        // and given (invalidating the reset links fails, after the new password was flushed)
        $container = self::getContainer();
        $tokenRepository = $this->getMockBuilder(ResetPasswordTokenRepository::class)
            ->setConstructorArgs([$container->get('doctrine')])
            ->onlyMethods(['invalidateUserTokens'])
            ->getMock();
        $tokenRepository->expects($this->once())
            ->method('invalidateUserTokens')
            ->willThrowException(new RuntimeException());
        $container->set(ResetPasswordTokenRepository::class, $tokenRepository);

        // when
        try {
            $container->get(ResetPasswordService::class)->resetPassword($token, 'NewSecurePass1!');
            self::fail('Expected password reset to fail');
        } catch (RuntimeException) {
        }

        // then (the old password still works)
        $dbUser = $container->get(UserRepository::class)->find($user->getId());
        $passwordHasher = $container->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($dbUser, 'Password1...'));
    }
}
