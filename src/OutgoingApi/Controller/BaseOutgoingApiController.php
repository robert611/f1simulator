<?php

declare(strict_types=1);

namespace OutgoingApi\Controller;

use OutgoingApi\Response\ApiResponseFactory;
use Shared\Controller\BaseController;
use Symfony\Component\HttpFoundation\Response;

class BaseOutgoingApiController extends BaseController
{
    // Positive int of max 18 digits, so it always fits PHP_INT_MAX (19 digits) and never fails the "int $id" argument
    public const string ID_REQUIREMENT = '[1-9][0-9]{0,17}';

    public static function getSubscribedServices(): array
    {
        return [
            ...parent::getSubscribedServices(),
            ApiResponseFactory::class,
        ];
    }

    protected function apiResponse(
        mixed $data,
        string $xmlRootName,
        string $xmlItemName = 'item',
        int $status = Response::HTTP_OK,
    ): Response {
        return $this->apiResponseFactory()->create($data, $xmlRootName, $xmlItemName, $status);
    }

    public function resourceNotFound(string $title): Response
    {
        return $this->apiResponseFactory()->problem($title, Response::HTTP_NOT_FOUND);
    }

    private function apiResponseFactory(): ApiResponseFactory
    {
        return $this->container->get(ApiResponseFactory::class);
    }
}
