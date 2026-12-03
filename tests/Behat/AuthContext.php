<?php

namespace Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Behat\Context\Environment\InitializedContextEnvironment;
use Behat\Behat\Hook\Scope\BeforeScenarioScope;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Exception;
use Symfony\Component\HttpFoundation\Request;

/**
 * Users, logging in and out.
 */
class AuthContext implements Context
{
    private FeatureContext $featureContext;

    #[BeforeScenario]
    public function gatherContexts(BeforeScenarioScope $scope): void
    {
        /** @var InitializedContextEnvironment $environment */
        $environment = $scope->getEnvironment();
        $this->featureContext = $environment->getContext(FeatureContext::class);
    }

    #[Given('there is a user :username')]
    public function thereIsAUser(string $username): void
    {
        // Password is always "Password1..."
        $this->featureContext->getFixtures()->aCustomUser($username, "$username@example.com");
    }

    /**
     * @throws Exception
     */
    #[Given('there is a user with status :status')]
    public function thereIsAUserWithStatus(string $status): void
    {
        $fixtures = $this->featureContext->getFixtures();

        match ($status) {
            'unverified' => $fixtures->anUnverifiedUser(),
            'blocked' => $fixtures->aBlockedUser(),
            'deleted' => $fixtures->aDeletedUser(),
            default => throw new Exception("Unknown user status: $status"),
        };
    }

    #[Given('I am logged in')]
    public function iAmLoggedIn(): void
    {
        $this->featureContext->getClient()->loginUser($this->featureContext->getFixtures()->aUser());
    }

    #[When('I log in as :username with password :password')]
    public function iLogInAs(string $username, string $password): void
    {
        $this->submitLoginForm($username, $password, false);
    }

    #[When('I log in as :username with password :password and check remember me')]
    public function iLogInWithRememberMe(string $username, string $password): void
    {
        $this->submitLoginForm($username, $password, true);
    }

    /**
     * @throws Exception
     */
    #[Then('I should be logged in')]
    public function iShouldBeLoggedIn(): void
    {
        if (null === $this->getToken()) {
            throw new Exception('Expected user to be logged in, but they are not');
        }
    }

    /**
     * @throws Exception
     */
    #[Then('I should not be logged in')]
    public function iShouldNotBeLoggedIn(): void
    {
        if (null !== $this->getToken()) {
            throw new Exception('Expected user to be logged out, but they are logged in');
        }
    }

    private function submitLoginForm(string $username, string $password, bool $rememberMe): void
    {
        $client = $this->featureContext->getClient();
        $crawler = $client->request(Request::METHOD_GET, '/login');
        $form = $crawler->selectButton('Zaloguj się')->form([
            '_username' => $username,
            '_password' => $password,
            '_remember_me' => $rememberMe,
        ]);

        $client->submit($form);
    }

    private function getToken(): ?object
    {
        return $this->featureContext->getClient()->getContainer()->get('security.token_storage')->getToken();
    }
}
