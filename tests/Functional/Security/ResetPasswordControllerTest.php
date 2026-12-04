<?php

declare(strict_types=1);

namespace Tests\Functional\Security;

use DateTimeImmutable;
use Mailer\AsyncCommand\SendEmail;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Security\Entity\User;
use Security\Repository\ResetPasswordTokenRepository;
use Security\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Tests\Common\Fixtures;

final class ResetPasswordControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    public function setUp(): void
    {
        $this->client = self::createClient();
        $this->fixtures = self::getContainer()->get(Fixtures::class);
    }

    #[Test]
    public function login_page_links_to_reset_password_page(): void
    {
        // when
        $this->client->request('GET', '/login');

        // then
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('a[href="/reset-password"]', 'Nie pamiętasz hasła?');
    }

    #[Test]
    public function reset_password_request_page_is_successful(): void
    {
        // when
        $this->client->request('GET', '/reset-password');

        // then
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Nie pamiętasz hasła?');
    }

    #[Test]
    public function user_will_receive_reset_password_email(): void
    {
        // given
        $this->fixtures->aCustomUser(username: 'LuckyLuck', email: 'lucky.luck@gmail.com');

        // when
        $this->requestPasswordReset('lucky.luck@gmail.com');

        // then
        $sent = $this->sentMessages();
        self::assertCount(1, $sent);
        /** @var SendEmail $message */
        $message = $sent[0]->getMessage();
        self::assertEquals(['lucky.luck@gmail.com'], $message->to);
        self::assertEquals('Resetowanie hasła', $message->subject);
        self::assertEquals('@mailer/reset_password/reset_password_pl.html.twig', $message->htmlTemplate);
        self::assertEquals('@mailer/reset_password/reset_password_pl.txt.twig', $message->plainTemplate);
        self::assertEquals('LuckyLuck', $message->contentParams['username']);
        self::assertEquals(60, $message->contentParams['expiresInMinutes']);
        self::assertMatchesRegularExpression(
            '#^http://localhost/reset-password/[0-9a-f]{64}$#',
            $message->contentParams['resetPasswordUrl'],
        );

        // and then
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Jeśli konto z tym adresem email istnieje');
    }

    #[Test]
    public function unknown_email_gets_the_same_message_but_no_email(): void
    {
        // when
        $this->requestPasswordReset('nobody@gmail.com');

        // then
        self::assertCount(0, $this->sentMessages());

        // and then
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Jeśli konto z tym adresem email istnieje');
    }

    #[Test]
    public function deleted_user_will_not_receive_reset_password_email(): void
    {
        // given
        $user = $this->fixtures->aDeletedUser();

        // when
        $this->requestPasswordReset($user->getEmail());

        // then
        self::assertResponseRedirects('/login');
        self::assertCount(0, $this->sentMessages());
    }

    #[Test]
    public function reset_password_email_can_be_sent_once_per_minute(): void
    {
        // given
        $this->fixtures->aCustomUser(username: 'LuckyLuck', email: 'lucky.luck@gmail.com');

        // when
        $this->requestPasswordReset('lucky.luck@gmail.com');
        self::assertCount(1, $this->sentMessages());

        // and when (the client reboots the kernel per request, so the transport only holds this request's messages)
        $this->requestPasswordReset('lucky.luck@gmail.com');

        // then
        self::assertCount(0, $this->sentMessages());
    }

    #[Test]
    public function user_can_set_new_password_with_link_from_email(): void
    {
        // given
        $user = $this->fixtures->aCustomUser(username: 'LuckyLuck', email: 'lucky.luck@gmail.com');
        $this->requestPasswordReset('lucky.luck@gmail.com');
        $resetPasswordUrl = $this->sentMessages()[0]->getMessage()->contentParams['resetPasswordUrl'];

        // when
        $crawler = $this->client->request('GET', $resetPasswordUrl);
        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Referrer-Policy', 'no-referrer');
        $this->client->submit($crawler->selectButton('Zapisz nowe hasło')->form([
            'reset_password_form[plainPassword][first]' => 'NewSecurePass1!',
            'reset_password_form[plainPassword][second]' => 'NewSecurePass1!',
        ]));

        // then
        self::assertResponseRedirects('/login');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Hasło zostało zmienione');

        // and then
        $user = $this->findUser($user->getId());
        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($user, 'NewSecurePass1!'));

        // and then the link cannot be used again
        $this->client->request('GET', $resetPasswordUrl);
        self::assertResponseRedirects('/reset-password');
    }

    #[Test]
    public function new_password_cannot_contain_username(): void
    {
        // given
        $user = $this->fixtures->aCustomUser(username: 'LuckyLuck', email: 'lucky.luck@gmail.com');
        $this->fixtures->aResetPasswordToken($user, 'valid-token', new DateTimeImmutable('+1 hour'));

        // when
        $crawler = $this->client->request('GET', '/reset-password/valid-token');
        $this->client->submit($crawler->selectButton('Zapisz nowe hasło')->form([
            'reset_password_form[plainPassword][first]' => 'LuckyLuck1234!',
            'reset_password_form[plainPassword][second]' => 'LuckyLuck1234!',
        ]));

        // then
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Hasło nie może zawierać');

        // and then
        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($this->findUser($user->getId()), 'Password1...'));
    }

    #[Test]
    public function user_sees_error_message_when_password_cannot_be_changed(): void
    {
        // given
        $user = $this->fixtures->aCustomUser(username: 'LuckyLuck', email: 'lucky.luck@gmail.com');
        $this->fixtures->aResetPasswordToken($user, 'valid-token', new DateTimeImmutable('+1 hour'));

        // and given (invalidating the reset links fails; the same container serves every request)
        $this->client->disableReboot();
        $tokenRepository = $this->getMockBuilder(ResetPasswordTokenRepository::class)
            ->setConstructorArgs([self::getContainer()->get('doctrine')])
            ->onlyMethods(['invalidateUserTokens'])
            ->getMock();
        $tokenRepository->expects($this->once())
            ->method('invalidateUserTokens')
            ->willThrowException(new RuntimeException());
        self::getContainer()->set(ResetPasswordTokenRepository::class, $tokenRepository);

        // when
        $crawler = $this->client->request('GET', '/reset-password/valid-token');
        $this->client->submit($crawler->selectButton('Zapisz nowe hasło')->form([
            'reset_password_form[plainPassword][first]' => 'NewSecurePass1!',
            'reset_password_form[plainPassword][second]' => 'NewSecurePass1!',
        ]));

        // then (user goes back to the form, and the link still works)
        self::assertResponseRedirects('/reset-password/valid-token');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Nie udało się zmienić hasła. Spróbuj ponownie.');

        // and then (the old password still works)
        $passwordHasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        self::assertTrue($passwordHasher->isPasswordValid($this->findUser($user->getId()), 'Password1...'));
    }

    #[Test]
    public function expired_link_is_rejected(): void
    {
        // given
        $user = $this->fixtures->aCustomUser(username: 'LuckyLuck', email: 'lucky.luck@gmail.com');
        $this->fixtures->aResetPasswordToken($user, 'expired-token', new DateTimeImmutable('-1 minute'));

        // when
        $this->client->request('GET', '/reset-password/expired-token');

        // then
        self::assertResponseRedirects('/reset-password');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Link do resetowania hasła jest nieprawidłowy lub wygasł.');
    }

    #[Test]
    public function not_existent_link_is_rejected(): void
    {
        // when
        $this->client->request('GET', '/reset-password/not-existent-token');

        // then
        self::assertResponseRedirects('/reset-password');
    }

    private function requestPasswordReset(string $email): void
    {
        $crawler = $this->client->request('GET', '/reset-password');
        $this->client->submit($crawler->selectButton('Wyślij link')->form([
            'reset_password_request_form[email]' => $email,
        ]));
    }

    /**
     * @return list<Envelope>
     */
    private function sentMessages(): array
    {
        return self::getContainer()->get('messenger.transport.async')->getSent();
    }

    private function findUser(int $id): User
    {
        return self::getContainer()->get(UserRepository::class)->find($id);
    }
}
