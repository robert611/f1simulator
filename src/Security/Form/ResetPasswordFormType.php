<?php

declare(strict_types=1);

namespace Security\Form;

use Security\Contract\PasswordConstraints;
use Security\Entity\User;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ResetPasswordFormType extends AbstractType
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var User $user */
        $user = $options['user'];
        $browserValidation = PasswordConstraints::createBrowserValidation(
            $this->translator->trans('password.front_validation', [], 'validators'),
        );

        $builder->add('plainPassword', RepeatedType::class, [
            'type' => PasswordType::class,
            'invalid_message' => 'password.mismatch',
            'required' => true,
            'constraints' => [
                ...PasswordConstraints::createSymfonyValidation(),
                new Callback(static function (mixed $value, ExecutionContextInterface $context) use ($user): void {
                    if (!is_string($value)) {
                        return;
                    }

                    foreach ([$user->getUsername(), $user->getEmail()] as $userData) {
                        if (false !== stripos($value, $userData)) {
                            $context->buildViolation('password.contains_user_data')->addViolation();

                            return;
                        }
                    }
                }),
            ],
            'first_options' => ['attr' => $browserValidation],
            'second_options' => ['attr' => $browserValidation],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setRequired('user');
        $resolver->setAllowedTypes('user', User::class);
    }
}
