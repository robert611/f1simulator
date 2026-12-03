<?php

namespace Tests\Behat;

use Behat\Behat\Context\Context;
use Behat\Hook\AfterScenario;
use Behat\Hook\BeforeScenario;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use DAMA\DoctrineTestBundle\Doctrine\DBAL\StaticDriver;
use Exception;
use Kernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\Dotenv\Dotenv;
use Symfony\Component\HttpFoundation\Request;
use Tests\Common\Fixtures;

/**
 * Shared kernel, client, DB transaction and generic HTTP steps.
 * Topic contexts (e.g. AuthContext) reach the client and fixtures through getClient() and getFixtures().
 */
class FeatureContext implements Context
{
    private KernelBrowser $client;
    private Fixtures $fixtures;

    /**
     * Initializes context.
     *
     * Every scenario gets its own context instance.
     * You can also pass arbitrary arguments to the
     * context constructor through behat.php.
     */
    public function __construct()
    {
        if (file_exists(__DIR__ . '/../../.env.test')) {
            new Dotenv()->usePutenv()->load(__DIR__ . '/../../.env.test');
        }

        if (file_exists(__DIR__ . '/../../.env.test.local')) {
            new Dotenv()->usePutenv()->load(__DIR__ . '/../../.env.test.local');
        }

        // Shared DB connection wrapped in a transaction, same as DAMA's PHPUnit extension does
        StaticDriver::setKeepStaticConnections(true);

        // Tworzymy klienta ręcznie
        $kernel = new Kernel('test', true); // environment 'test', debug true
        $kernel->boot();

        $this->client = new KernelBrowser($kernel);
        $this->fixtures = $kernel->getContainer()->get('test.service_container')->get(Fixtures::class);
    }

    public function getClient(): KernelBrowser
    {
        return $this->client;
    }

    public function getFixtures(): Fixtures
    {
        return $this->fixtures;
    }

    #[BeforeScenario]
    public function beginTransaction(): void
    {
        StaticDriver::beginTransaction();
    }

    #[AfterScenario]
    public function rollBackTransaction(): void
    {
        StaticDriver::rollBack();
        $this->client->getKernel()->shutdown();
    }

    #[Given('I am on :path')]
    #[When('I go to :path')]
    public function iAmOn(string $path): void
    {
        $this->client->request(Request::METHOD_GET, $path);
    }

    #[When('I follow the redirect')]
    public function iFollowTheRedirect(): void
    {
        $this->client->followRedirect();
    }

    /**
     * @throws Exception
     */
    #[Then('I should see :text')]
    public function iShouldSee(string $text): void
    {
        if (!str_contains($this->client->getResponse()->getContent(), $text)) {
            throw new Exception("Expected text not found: $text");
        }
    }

    /**
     * @throws Exception
     */
    #[Then('the response status should be :status')]
    public function theResponseStatusShouldBe(int $status): void
    {
        $response = $this->client->getResponse();
        $responseStatus = $response->getStatusCode();

        if ($status !== $responseStatus) {
            throw new Exception("Response status is: $responseStatus, error: {$response->getContent()}");
        }
    }

    /**
     * @throws Exception
     */
    #[Then('the page title should be :title')]
    public function thePageTitleShouldBe(string $title): void
    {
        if (!preg_match('/<title>(.*?)<\/title>/', $this->client->getResponse()->getContent(), $matches)) {
            throw new Exception('No <title> tag found');
        }

        if (trim($matches[1]) !== $title) {
            throw new Exception(sprintf(
                'Expected title "%s" but got "%s"',
                $title,
                trim($matches[1]),
            ));
        }
    }

    /**
     * @throws Exception
     */
    #[Then('I should be redirected to :path')]
    public function iShouldBeRedirectedTo(string $path): void
    {
        $response = $this->client->getResponse();
        $location = $response->headers->get('Location');

        if (!$response->isRedirect() || parse_url((string) $location, PHP_URL_PATH) !== $path) {
            throw new Exception(sprintf(
                'Expected redirect to "%s", got status %d with location "%s"',
                $path,
                $response->getStatusCode(),
                $location,
            ));
        }
    }

    /**
     * @throws Exception
     */
    #[Then('I should be on :path')]
    public function iShouldBeOn(string $path): void
    {
        $currentPath = $this->client->getRequest()->getPathInfo();

        if ($currentPath !== $path) {
            throw new Exception("Expected to be on \"$path\", but I am on \"$currentPath\"");
        }
    }

    /**
     * @throws Exception
     */
    #[Then('I should receive a :name cookie')]
    public function iShouldReceiveACookie(string $name): void
    {
        if (!$this->responseHasCookie($name)) {
            throw new Exception("Expected cookie \"$name\" was not set");
        }
    }

    /**
     * @throws Exception
     */
    #[Then('I should not receive a :name cookie')]
    public function iShouldNotReceiveACookie(string $name): void
    {
        if ($this->responseHasCookie($name)) {
            throw new Exception("Cookie \"$name\" should not be set");
        }
    }

    private function responseHasCookie(string $name): bool
    {
        foreach ($this->client->getResponse()->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $name && null !== $cookie->getValue()) {
                return true;
            }
        }

        return false;
    }
}
