<?php

namespace Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Behat\Context\Environment\InitializedContextEnvironment;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Hook\BeforeScenario;
use Behat\Step\Then;
use Behat\Step\When;
use Exception;
use Mailer\AsyncCommand\SendEmail;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Messenger\Transport\InMemory\InMemoryTransport;

/**
 * Registration form and account confirmation email.
 */
class RegistrationContext implements Context
{
    private FeatureContext $featureContext;
    private ?string $confirmationUrl = null;

    #[BeforeScenario]
    public function gatherContexts(BeforeScenarioScope $scope): void
    {
        /** @var InitializedContextEnvironment $environment */
        $environment = $scope->getEnvironment();
        $this->featureContext = $environment->getContext(FeatureContext::class);
    }

    #[When('I register as :username with email :email')]
    public function iRegisterAs(string $username, string $email): void
    {
        $this->submitRegistrationForm([
            'registration_form[username]' => $username,
            'registration_form[email]' => $email,
        ]);
    }

    /**
     * Fills the form with valid data and changes only the given field.
     *
     * @throws Exception
     */
    #[When('I register with :field set to :value')]
    public function iRegisterWith(string $field, string $value): void
    {
        $this->submitRegistrationForm(match ($field) {
            'username' => ['registration_form[username]' => $value],
            'email' => ['registration_form[email]' => $value],
            'password' => [
                'registration_form[plainPassword][first]' => $value,
                'registration_form[plainPassword][second]' => $value,
            ],
            'repeated password' => ['registration_form[plainPassword][second]' => $value],
            'country' => ['registration_form[country]' => $value],
            'terms' => ['registration_form[agreeTerms]' => 'accepted' === $value],
            default => throw new Exception("Unknown registration field: $field"),
        });
    }

    /**
     * Must run right after registering: the next request reboots the kernel and empties the transport.
     *
     * @throws Exception
     */
    #[Then('a confirmation email should be sent to :email')]
    public function aConfirmationEmailShouldBeSentTo(string $email): void
    {
        /** @var InMemoryTransport $transport */
        $transport = $this->featureContext->getClient()->getContainer()->get('messenger.transport.async');

        foreach ($transport->getSent() as $envelope) {
            $message = $envelope->getMessage();

            if ($message instanceof SendEmail && [$email] === $message->to) {
                $this->confirmationUrl = $message->contentParams['verificationUrl'];

                return;
            }
        }

        throw new Exception("No confirmation email was sent to \"$email\"");
    }

    /**
     * @throws Exception
     */
    #[When('I open the confirmation link from the email')]
    public function iOpenTheConfirmationLink(): void
    {
        if (null === $this->confirmationUrl) {
            throw new Exception('No confirmation email was checked before opening its link');
        }

        $this->featureContext->getClient()->request(Request::METHOD_GET, $this->confirmationUrl);
    }

    private function submitRegistrationForm(array $overrides): void
    {
        $client = $this->featureContext->getClient();
        $crawler = $client->request(Request::METHOD_GET, '/register');
        $form = $crawler->selectButton('submit_button')->form([
            'registration_form[username]' => 'new_driver',
            'registration_form[email]' => 'new_driver@example.com',
            'registration_form[plainPassword][first]' => 'Password1...',
            'registration_form[plainPassword][second]' => 'Password1...',
            'registration_form[country]' => 'PL',
            'registration_form[agreeTerms]' => true,
            ...$overrides,
        ]);

        $client->submit($form);
    }
}
