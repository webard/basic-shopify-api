<?php

namespace Gnikyt\BasicShopifyAPI\Test\Clients;

use Exception;
use Gnikyt\BasicShopifyAPI\Options;
use Gnikyt\BasicShopifyAPI\Session;
use Gnikyt\BasicShopifyAPI\Test\BaseTest;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response as GuzzleResponse;

/**
 * Failures without a response (timeouts, connection errors) come back in the
 * same envelope as HTTP errors, sync and async alike (gnikyt/Basic-Shopify-API#134).
 */
class FailureTest extends BaseTest
{
    public function testGraphNetworkFailureIsAnEnvelope(): void
    {
        $failure = new ConnectException('cURL error 28: Operation timed out', new Request('POST', 'https://example.myshopify.com'));
        $api = $this->api([$failure]);

        $response = $api->graph('{ shop { name } }');

        $this->assertTrue($response['errors']);
        $this->assertNull($response['response']);
        $this->assertNull($response['status']);
        $this->assertNull($response['body']);
        $this->assertSame($failure, $response['exception']);
    }

    public function testRestNetworkFailureIsAnEnvelope(): void
    {
        $failure = new ConnectException('cURL error 28: Operation timed out', new Request('GET', 'https://example.myshopify.com'));
        $api = $this->api([$failure]);

        $response = $api->rest('GET', '/admin/shop.json');

        $this->assertTrue($response['errors']);
        $this->assertNull($response['status']);
        $this->assertNull($response['link']);
        $this->assertSame($failure, $response['exception']);
    }

    public function testRequestFailureWithoutAResponseIsAnEnvelope(): void
    {
        // Guzzle 8: a RequestException has no response accessor at all
        $failure = new RequestException('Could not read the request body', new Request('POST', 'https://example.myshopify.com'));
        $api = $this->api([$failure]);

        $response = $api->graph('{ shop { name } }');

        $this->assertTrue($response['errors']);
        $this->assertNull($response['response']);
        $this->assertNull($response['status']);
        $this->assertSame($failure, $response['exception']);
    }

    public function testAsyncNetworkFailureResolvesToAnEnvelope(): void
    {
        $failure = new ConnectException('Connection refused', new Request('POST', 'https://example.myshopify.com'));
        $api = $this->api([$failure, $failure]);

        $graph = $api->graphAsync('{ shop { name } }')->wait();
        $rest = $api->restAsync('GET', '/admin/shop.json')->wait();

        $this->assertTrue($graph['errors']);
        $this->assertSame($failure, $graph['exception']);
        $this->assertTrue($rest['errors']);
        $this->assertSame($failure, $rest['exception']);
    }

    public function testAsyncHttpFailureResolvesToAnEnvelope(): void
    {
        $api = $this->api([new GuzzleResponse(422, [], '{"errors":"Invalid input"}')]);

        $response = $api->graphAsync('{ shop { name } }')->wait();

        $this->assertTrue($response['errors']);
        $this->assertSame(422, $response['status']);
        $this->assertSame('Invalid input', $response['body']);
    }

    public function testAsyncOtherRejectionStaysARejection(): void
    {
        $api = $this->api([new Exception('Not a transfer failure')]);

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Not a transfer failure');

        $api->restAsync('GET', '/admin/shop.json')->wait();
    }

    public function testRestMethodIsSentUpperCase(): void
    {
        $api = $this->api([new GuzzleResponse(200, [], '{"shop":{}}')]);

        $api->rest('get', '/admin/shop.json', ['limit' => 1]);

        $request = $api->getOptions()->getGuzzleHandler()->getLastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('limit=1', $request->getUri()->getQuery());
    }

    public function testRestScalarHeadersAreSentAsStrings(): void
    {
        $api = $this->api([new GuzzleResponse(200, [], '{"shop":{}}')]);

        $api->rest('GET', '/admin/shop.json', null, ['X-Number' => 5, 'X-List' => [1, 'two'], 'X-Off' => false]);

        $request = $api->getOptions()->getGuzzleHandler()->getLastRequest();
        $this->assertSame(['5'], $request->getHeader('X-Number'));
        $this->assertSame(['1', 'two'], $request->getHeader('X-List'));
        $this->assertSame([''], $request->getHeader('X-Off'));
    }

    public function testPublicRestCallWithoutATokenSendsAnEmptyTokenHeader(): void
    {
        $api = $this->api([new GuzzleResponse(401, [], '{"errors":"[API] Invalid API key or access token"}')], null);

        $response = $api->rest('GET', '/admin/shop.json');

        $request = $api->getOptions()->getGuzzleHandler()->getLastRequest();
        $this->assertSame([''], $request->getHeader('X-Shopify-Access-Token'));
        $this->assertSame(401, $response['status']);
    }

    private function api(array $responses, ?string $token = 'token')
    {
        $api = $this->buildClient($responses, function (Options $options): Options {
            return $options->setApiKey('123')->disableRateLimiting();
        });
        $api->setSession(new Session('example.myshopify.com', $token));

        return $api;
    }
}
