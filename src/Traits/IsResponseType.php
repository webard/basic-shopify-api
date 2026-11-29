<?php

namespace Gnikyt\BasicShopifyAPI\Traits;

use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Psr\Http\Message\ResponseInterface;

/**
 * Determine GraphQL or REST response type.
 */
trait IsResponseType
{
    /**
     * Check if this is a REST request by sniffing headers.
     *
     * @param ResponseInterface $response
     *
     * @return bool
     */
    protected function isRestResponse(ResponseInterface $response): bool
    {
        return $this->restLimitHeader($response) !== null;
    }

    /**
     * Check if this is a GraphQL request by sniffing headers.
     *
     * @param ResponseInterface $response
     *
     * @return bool
     */
    protected function isGraphResponse(ResponseInterface $response): bool
    {
        return !$this->isRestResponse($response);
    }

    /**
     * The REST call limit header ("made/limit"), when the response has one.
     *
     * @param ResponseInterface $response
     *
     * @return string|null
     */
    protected function restLimitHeader(ResponseInterface $response): ?string
    {
        foreach ([BasicShopifyAPI::HEADER_REST_API_CALL_LIMIT, BasicShopifyAPI::HEADER_REST_API_LIMITS] as $name) {
            if ($response->hasHeader($name)) {
                return $response->getHeaderLine($name);
            }
        }

        return null;
    }
}
