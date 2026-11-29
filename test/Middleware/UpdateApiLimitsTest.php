<?php

namespace Gnikyt\BasicShopifyAPI\Test\Middleware;

use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Gnikyt\BasicShopifyAPI\Middleware\UpdateApiLimits;
use Gnikyt\BasicShopifyAPI\Session;
use Gnikyt\BasicShopifyAPI\Test\BaseTest;
use GuzzleHttp\Promise\Promise;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

class UpdateApiLimitsTest extends BaseTest
{
    public function testRestRuns(): void
    {
        // Create the client
        $api = $this->buildClient([]);
        $api->setSession(new Session('example.myshopify.com'));

        // Create the middleware instance
        $mw = new UpdateApiLimits($api);

        // Ensure its empty
        $previous = $api->getRestClient()->getLimitStore()->get($api->getSession());

        // Run a request
        $promise = $mw(
            function (RequestInterface $request, array $options) {
                $promise = new Promise();
                $promise->resolve(
                    new Response(
                        200,
                        [BasicShopifyAPI::HEADER_REST_API_LIMITS => '79/80']
                    )
                );

                return $promise;
            }
        )(new Request('GET', '/admin/shop.json'), []);
        $promise->wait();

        // Check we have timestamp now
        $this->assertNotEquals(
            $previous,
            $api->getRestClient()->getLimitStore()->get($api->getSession())
        );
    }

    public function testRestRunsWithTheHeaderAsShopifySendsIt(): void
    {
        // gnikyt/Basic-Shopify-API#153: Shopify sends X-Shopify-Shop-Api-Call-Limit
        $api = $this->buildClient([]);
        $api->setSession(new Session('example.myshopify.com'));
        $mw = new UpdateApiLimits($api);

        $promise = $mw(
            function (RequestInterface $request, array $options) {
                $promise = new Promise();
                $promise->resolve(new Response(200, ['X-Shopify-Shop-Api-Call-Limit' => '32/40']));

                return $promise;
            }
        )(new Request('GET', '/admin/shop.json'), []);
        $promise->wait();

        $this->assertSame(
            [['left' => 8, 'made' => 32, 'limit' => 40]],
            $api->getRestClient()->getLimitStore()->get($api->getSession())
        );
        $this->assertSame([], $api->getGraphClient()->getLimitStore()->get($api->getSession()));
    }

    public function testGraphRuns(): void
    {
        // Create the client
        $api = $this->buildClient([]);
        $api->setSession(new Session('example.myshopify.com'));

        // Create the middleware instance
        $mw = new UpdateApiLimits($api);

        // Ensure its empty
        $previous = $api->getGraphClient()->getLimitStore()->get($api->getSession());

        // Run a request
        $promise = $mw(
            function (RequestInterface $request, array $options) {
                $promise = new Promise();
                $promise->resolve(
                    new Response(
                        200,
                        [],
                        file_get_contents(__DIR__.'/../fixtures/graphql/shop_products.json')
                    )
                );

                return $promise;
            }
        )(new Request('GET', '/admin/api/graphql.json'), []);
        $promise->wait();

        // Check we have timestamp now
        $this->assertNotEquals(
            $previous,
            $api->getGraphClient()->getLimitStore()->get($api->getSession())
        );
    }
}
