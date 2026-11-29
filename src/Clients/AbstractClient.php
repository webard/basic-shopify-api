<?php

namespace Gnikyt\BasicShopifyAPI\Clients;

use Exception;
use Gnikyt\BasicShopifyAPI\Contracts\ClientAware;
use Gnikyt\BasicShopifyAPI\Contracts\LimitAccesser;
use Gnikyt\BasicShopifyAPI\Contracts\Respondable;
use Gnikyt\BasicShopifyAPI\Contracts\SessionAware;
use Gnikyt\BasicShopifyAPI\Contracts\StateStorage;
use Gnikyt\BasicShopifyAPI\Contracts\TimeAccesser;
use Gnikyt\BasicShopifyAPI\Contracts\TimeDeferrer;
use Gnikyt\BasicShopifyAPI\Options;
use Gnikyt\BasicShopifyAPI\Session;
use Gnikyt\BasicShopifyAPI\Traits\ResponseTransform;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\Uri;
use Psr\Http\Message\ResponseInterface;
use Throwable;

/**
 * Base client class.
 */
abstract class AbstractClient implements TimeAccesser, SessionAware, LimitAccesser, ClientAware, Respondable
{
    use ResponseTransform;

    /**
     * Builds the failure envelope of a request.
     *
     * @param TransferException $e The failure.
     *
     * @return array
     */
    abstract public function handleFailure(TransferException $e): array;

    /**
     * The time store implementation.
     *
     * @var StateStorage
     */
    protected $tstore;

    /**
     * The limits store implementation.
     *
     * @var StateStorage
     */
    protected $lstore;

    /**
     * The time deferrer implementation.
     *
     * @var TimeDeferrer
     */
    protected $tdeferrer;

    /**
     * The API session.
     *
     * @var Session|null
     */
    protected $session;

    /**
     * The Guzzle client.
     *
     * @var ClientInterface
     */
    protected $client;

    /**
     * The options.
     *
     * @var Options
     */
    protected $options;

    /**
     * Setup.
     *
     * @param StateStorage $tstore    The time store implementation.
     * @param StateStorage $lstore    The limits store implementation.
     * @param TimeDeferrer $tdeferrer The time deferrer implementation.
     *
     * @return self
     */
    public function __construct(StateStorage $tstore, StateStorage $lstore, TimeDeferrer $tdeferrer)
    {
        $this->tstore = $tstore;
        $this->lstore = $lstore;
        $this->tdeferrer = $tdeferrer;
    }

    /**
     * {@inheritdoc}
     */
    public function getBaseUri(): Uri
    {
        if ($this->session === null || $this->session->getShop() === null) {
            // Shop is required
            throw new Exception('Shopify domain missing for API calls');
        }

        return new Uri("https://{$this->session->getShop()}");
    }

    /**
     * {@inheritdoc}
     */
    public function getTimeDeferrer(): TimeDeferrer
    {
        return $this->tdeferrer;
    }

    /**
     * {@inheritdoc}
     */
    public function getTimeStore(): StateStorage
    {
        return $this->tstore;
    }

    /**
     * {@inheritdoc}
     */
    public function getLimitStore(): StateStorage
    {
        return $this->lstore;
    }

    /**
     * {@inheritdoc}
     */
    public function setSession(Session $session): void
    {
        $this->session = $session;
    }

    /**
     * {@inheritdoc}
     */
    public function getSession(): ?Session
    {
        return $this->session;
    }

    /**
     * {@inheritdoc}
     */
    public function setClient(ClientInterface $client): void
    {
        $this->client = $client;
    }

    /**
     * {@inheritdoc}
     */
    public function getClient(): ClientInterface
    {
        return $this->client;
    }

    /**
     * {@inheritdoc}
     */
    public function setOptions(Options $options): void
    {
        $this->options = $options;
    }

    /**
     * {@inheritdoc}
     */
    public function getOptions(): Options
    {
        return $this->options;
    }

    /**
     * Handles a rejected async request: Guzzle transfer failures become the
     * failure envelope (like a sync request), anything else stays a rejection.
     *
     * @param mixed $reason The rejection reason.
     *
     * @throws Throwable When the reason is not a Guzzle transfer failure.
     *
     * @return array
     */
    public function handleRejection($reason): array
    {
        if ($reason instanceof TransferException) {
            return $this->handleFailure($reason);
        }

        if ($reason instanceof Throwable) {
            throw $reason;
        }

        throw new Exception('Request was rejected: '.(is_scalar($reason) ? (string) $reason : get_debug_type($reason)));
    }

    /**
     * The response of a failed request, when there is one.
     * Guzzle 7 exposes it on every RequestException (nullable), Guzzle 8 only on a
     * ResponseException; network failures (timeouts, connection errors) have none.
     *
     * @param TransferException $e The failure.
     *
     * @return ResponseInterface|null
     */
    protected function responseOf(TransferException $e): ?ResponseInterface
    {
        if (!method_exists($e, 'getResponse')) {
            return null;
        }

        $response = $e->getResponse();

        return $response instanceof ResponseInterface ? $response : null;
    }
}
