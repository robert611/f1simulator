<?php

declare(strict_types=1);

namespace Account\Validator;

use Security\SecurityFacadeInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

final class EmailRemainsAvailableValidator extends ConstraintValidator
{
    public function __construct(
        private readonly SecurityFacadeInterface $securityFacade,
    ) {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof EmailRemainsAvailable) {
            return;
        }

        if (null === $value || '' === $value) {
            return;
        }

        if ($this->securityFacade->isEmailTaken((string) $value)) {
            $this->context
                ->buildViolation($constraint->message)
                ->addViolation();
        }
    }
}
