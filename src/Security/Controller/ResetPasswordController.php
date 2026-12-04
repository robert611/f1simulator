<?php

declare(strict_types=1);

namespace Security\Controller;

use Psr\Log\LoggerInterface;
use Security\Form\ResetPasswordFormType;
use Security\Form\ResetPasswordRequestFormType;
use Security\Repository\ResetPasswordTokenRepository;
use Security\Service\ResetPasswordService;
use Shared\Controller\BaseController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Throwable;

final class ResetPasswordController extends BaseController
{
    public function __construct(
        private readonly ResetPasswordService $resetPasswordService,
        private readonly ResetPasswordTokenRepository $tokenRepository,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/reset-password', name: 'app_reset_password_request', methods: ['GET', 'POST'])]
    public function request(Request $request): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_index');
        }

        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->resetPasswordService->sendResetEmail($form->get('email')->getData(), $request->getLocale());

            $this->addFlash('success', $this->translator->trans('reset_password.request.email_sent', [], 'front'));

            return $this->redirectToRoute('app_login');
        }

        return $this->render('@security/reset_password/request.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/reset-password/{token}', name: 'app_reset_password', methods: ['GET', 'POST'])]
    public function reset(string $token, Request $request): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_index');
        }

        $resetPasswordToken = $this->tokenRepository->findOneByPlainToken($token);

        if (null === $resetPasswordToken || false === $resetPasswordToken->isValidAndNotExpired()) {
            $this->addFlash('warning', $this->translator->trans('reset_password.reset.invalid_link', [], 'front'));

            return $this->redirectToRoute('app_reset_password_request');
        }

        $form = $this->createForm(ResetPasswordFormType::class, options: ['user' => $resetPasswordToken->getUser()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->resetPasswordService->resetPassword($resetPasswordToken, $form->get('plainPassword')->getData());
            } catch (Throwable $e) {
                $this->logger->error('Password reset failed', ['exception' => $e]);
                $this->addFlash('error', $this->translator->trans('reset_password.reset.failed', [], 'front'));

                return $this->redirectToRoute('app_reset_password', ['token' => $token]);
            }

            $this->addFlash('success', $this->translator->trans('reset_password.reset.password_changed', [], 'front'));

            return $this->redirectToRoute('app_login');
        }

        $response = $this->render('@security/reset_password/reset.html.twig', [
            'form' => $form->createView(),
        ]);
        // The token is in the URL, so it must not leak to other sites (e.g. CDNs) through the Referer header
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
