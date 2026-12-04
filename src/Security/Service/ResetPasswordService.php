<?php

declare(strict_types=1);

namespace Security\Service;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Mailer\Contract\GenericEmail;
use Mailer\MailerFacadeInterface;
use SensitiveParameter;
use Security\Entity\ResetPasswordToken;
use Security\Repository\ResetPasswordTokenRepository;
use Security\Repository\UserRepository;
use Shared\Service\TokenGenerator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final readonly class ResetPasswordService
{
    private const int TOKEN_LIFETIME_MINUTES = 60;

    public function __construct(
        private UserRepository $userRepository,
        private ResetPasswordTokenRepository $tokenRepository,
        private EntityManagerInterface $entityManager,
        private MailerFacadeInterface $mailerFacade,
        private RouterInterface $router,
        private TranslatorInterface $translator,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    /**
     * Unknown and deleted accounts, and requests repeated within a minute, are skipped silently,
     * so the caller always shows the same message and does not reveal which emails are registered.
     */
    public function sendResetEmail(string $email, string $locale): void
    {
        $user = $this->userRepository->findOneBy(['email' => $email]);

        if (null === $user || $user->isDeleted()) {
            return;
        }

        $lastToken = $this->tokenRepository->findLastTokenForUser($user->getId());

        if (null !== $lastToken && $lastToken->getCreatedAt() > new DateTimeImmutable('-1 minute')) {
            return;
        }

        $plainToken = TokenGenerator::bin2hex(32);

        // Only the newest link works; if saving it fails, the old links stay usable
        $this->entityManager->wrapInTransaction(function () use ($user, $plainToken): void {
            $this->tokenRepository->invalidateUserTokens($user->getId());
            $this->entityManager->persist(ResetPasswordToken::create(
                $user,
                $plainToken,
                new DateTimeImmutable(sprintf('+%d minutes', self::TOKEN_LIFETIME_MINUTES)),
            ));
        });

        $template = 'pl' === $locale ? 'reset_password_pl' : 'reset_password_en';

        $this->mailerFacade->send(
            new GenericEmail(
                to: [$user->getEmail()],
                subject: $this->translator->trans('reset_password.mail_subject', [], 'front'),
                htmlTemplate: "@mailer/reset_password/$template.html.twig",
                plainTemplate: "@mailer/reset_password/$template.txt.twig",
                contentParams: [
                    'username' => $user->getUsername(),
                    'resetPasswordUrl' => $this->router->generate(
                        'app_reset_password',
                        ['token' => $plainToken],
                        UrlGeneratorInterface::ABSOLUTE_URL,
                    ),
                    'expiresInMinutes' => self::TOKEN_LIFETIME_MINUTES,
                ],
            ),
        );
    }

    public function resetPassword(ResetPasswordToken $token, #[SensitiveParameter] string $newPassword): void
    {
        $user = $token->getUser();
        $passwordHash = $this->passwordHasher->hashPassword($user, $newPassword);

        // All-or-nothing: the password must not change while the reset link stays usable
        $this->entityManager->wrapInTransaction(function () use ($user, $passwordHash): void {
            $user->setPassword($passwordHash);
            $user->setUpdatedAt(new DateTimeImmutable());
            $this->entityManager->flush();

            $this->tokenRepository->invalidateUserTokens($user->getId());
        });
    }
}
