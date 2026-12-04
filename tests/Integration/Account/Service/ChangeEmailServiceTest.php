<?php

declare(strict_types=1);

namespace Tests\Integration\Account\Service;

use Account\Entity\ChangeEmailConfirmationToken;
use Account\Form\ChangeEmail\ChangeEmailTypeDTO;
use Account\Service\ChangeEmailService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Events;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Tests\Common\Fixtures;

final class ChangeEmailServiceTest extends KernelTestCase
{
    #[Test]
    public function no_email_is_sent_when_confirmation_link_cannot_be_saved(): void
    {
        // given
        $container = self::getContainer();
        $user = $container->get(Fixtures::class)->aUser();
        $formData = new ChangeEmailTypeDTO();
        $formData->newEmail = 'new_email@gmail.com';

        // and given (saving the confirmation link fails)
        $container->get(EntityManagerInterface::class)->getEventManager()->addEventListener(
            Events::prePersist,
            new class () {
                public function prePersist(PrePersistEventArgs $args): void
                {
                    if ($args->getObject() instanceof ChangeEmailConfirmationToken) {
                        throw new RuntimeException();
                    }
                }
            },
        );

        // when
        try {
            $container->get(ChangeEmailService::class)->notifyUserInboxToConfirmChangingEmail($formData, $user, 'pl');
            self::fail('Expected saving the confirmation link to fail');
        } catch (RuntimeException) {
        }

        // then (no email with a link that does not work)
        self::assertCount(0, $container->get('messenger.transport.async')->getSent());
    }
}
