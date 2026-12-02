<?php

declare(strict_types=1);

namespace OutgoingApi\Response;

use OutgoingApi\ContentNegotiation\ApiFormat;
use OutgoingApi\ContentNegotiation\ContentNegotiator;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Renders HTTP errors of the API (e.g. unknown route, invalid id, wrong method) as problem details documents.
 */
final readonly class ApiExceptionSubscriber implements EventSubscriberInterface
{
    // Router errors are thrown before route attributes exist, so match API requests by path like the "api" firewall
    private const string API_PATH_PATTERN = '#^/api(?!/doc)#';

    public function __construct(
        private ContentNegotiator $contentNegotiator,
        private ApiResponseFactory $apiResponseFactory,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => 'onKernelException',
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $exception = $event->getThrowable();

        if (
            !$exception instanceof HttpExceptionInterface
            || !preg_match(self::API_PATH_PATTERN, $request->getPathInfo())
        ) {
            return;
        }

        $format = $this->contentNegotiator->negotiate($request->headers->get('Accept'))->format ?? ApiFormat::default();
        $request->setRequestFormat($format->value);

        $status = $exception->getStatusCode();
        $response = $this->apiResponseFactory->problem(Response::$statusTexts[$status] ?? 'Error', $status);
        $response->headers->add($exception->getHeaders());

        $event->setResponse($response);
    }
}
