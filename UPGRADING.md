# Upgrading

# gnikyt/basic-shopify-api v11 -> webard/basic-shopify-api v12

Replace the package; the namespace and the public API stay:

```bash
composer remove gnikyt/basic-shopify-api
composer require webard/basic-shopify-api
```

A project that gets the original only through another package (e.g. `kyon147/laravel-shopify`) just requires
`webard/basic-shopify-api` — it `replace`s the original. To be explicit, add `"replace": {"gnikyt/basic-shopify-api": "*"}`
to the root `composer.json`.

What can change for you:

* PHP 8.2 or newer.
* A network failure (timeout, refused connection) no longer throws `GuzzleHttp\Exception\ConnectException` from
  `rest()` / `graph()`: it returns `['errors' => true, 'status' => null, 'response' => null, 'exception' => $e, ...]`.
  Check `errors` (as for HTTP errors) instead of catching it.
* If you extend `Clients\Graph` / `Clients\Rest` and override `handleFailure()`, its parameter is now
  `GuzzleHttp\Exception\TransferException`.
* On Guzzle 8 the `exception` of a 4xx / 5xx envelope is a `ResponseException` subclass (`ClientException` /
  `ServerException`, still `RequestException`s); `RequestException::getResponse()` no longer exists there.
* `graphAsync()` / `restAsync()` are typed `PromiseInterface` (was the concrete `Promise`).


# v8.0.0 -> v9.0.0

Breaking changes, complete library rewrite.

While the requesting functions and responses are more-less the same, there's a change in initing the library.

### Initing

Before:

```php
use Gnikyt\BasicShopifyAPI;

$api = new BasicShopifyAPI([true/false], $options);
$api->set...();
```

Now:

```php
use Gnikyt\BasicShopifyAPI\BasicShopifyAPI;
use Gnikyt\BasicShopifyAPI\Options;

$options = new Options();
$options->set...();

$api = new BasicShopifyAPI($options);
```

### Responses

Responses previously was a `stdClass`, it is now an `array`.

`body` value of the response is now also an instance of `Gnikyt\BasicShopifyAPI\ResponseAccess` which allows for accessing the decoded JSON as an array or stdClass.

Example:

```php
$response = $api->rest('GET', '/admin/shop.json');
echo $response['body']['name'];
// or
echo $response['body']->name;
```

### Misc

- Rate limiting is built-in with defaults
- Retrying requests is now built-in using external middleware which will try requests at default of 2 times
- Shopify's new `X-Retry-After` is respected
- Shopify's new REST header for API call limits is respected

# v7.x.x -> v8.0.0

No upgrading required.

# v6.x.x -> v7.0.0

No upgrading required.

# v5.x.x -> v6.0.0

`errors` on the resulting object now returns a boolean instead of an object. The `body` will not contain the error response.

`rest` will remain the same, however, there is now `restAsync` which will return a Guzzle promise should you choose to use it.

# v4.x.x -> v5.x.x

No upgrading is required if you do not capture 400-500 exceptions from Guzzle yourself. If you do, the library now handles these exceptions internally and returns them inside the resulting object.

# v1.x.x -> v3.0.0

+ `getApiCalls()` now takes two arguments, first being rest|graph, second being the key

Old:

```php
getApiCalls('left');
```

New:

```php
getApiCalls('rest', 'left');
```

+ `request()` still exists, and is aliased to `rest()` but encourage you to move all REST calls to the new `rest()` method name
