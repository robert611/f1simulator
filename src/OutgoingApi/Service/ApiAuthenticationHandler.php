<?php

declare(strict_types=1);

namespace OutgoingApi\Service;

use Security\Contract\UserIsBlockedException;
use Security\Contract\UserIsDeletedException;
use Security\Contract\UserNotConfirmedException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final class ApiAuthenticationHandler implements AuthenticationEntryPointInterface, AuthenticationFailureHandlerInterface
{
    public function start(Request $request, ?AuthenticationException $authException = null): Response
    {
        return $this->unauthorized(
            'Provide an API token in the "Authorization: Bearer" header.',
            'Bearer',
        );
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $detail = match (true) {
            $exception instanceof UserNotConfirmedException => 'The account that owns this API token is not verified.',
            $exception instanceof UserIsBlockedException => 'The account that owns this API token is blocked.',
            $exception instanceof UserIsDeletedException => 'The account that owns this API token is deleted.',
            default => 'The provided API token is invalid.',
        };

        return $this->unauthorized($detail, 'Bearer error="invalid_token"');
    }

    private function unauthorized(string $detail, string $wwwAuthenticate): JsonResponse
    {
        return new JsonResponse(
            [
                'title' => 'Authentication required.',
                'status' => Response::HTTP_UNAUTHORIZED,
                'detail' => $detail,
            ],
            Response::HTTP_UNAUTHORIZED,
            [
                'Content-Type' => 'application/problem+json',
                'WWW-Authenticate' => $wwwAuthenticate,
                'Cache-Control' => 'no-store',
            ],
        );
    }
}
