<?php

declare(strict_types=1);

namespace Security\Service;

use Security\Contract\UserIsBlockedException;
use Security\Contract\UserIsDeletedException;
use Security\Contract\UserNotConfirmedException;
use Security\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class UserChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        /** @var User $user */
        if (false === $user->isVerified()) {
            throw new UserNotConfirmedException('account_not_confirmed_checker', $user->getId());
        }

        if (true === $user->isBlocked()) {
            throw new UserIsBlockedException('account_blocked_checker');
        }

        if (true === $user->isDeleted()) {
            throw new UserIsDeletedException('account_deleted_checker');
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        // Do nothing
    }
}
