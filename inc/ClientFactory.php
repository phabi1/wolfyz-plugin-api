<?php

namespace Wolf\Api;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Promise\Create;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

class ClientFactory
{
    /** @return array{0: string, 1: string} base URIs of the API and of the auth server */
    private static function baseUris(): array
    {
        if ((bool) get_option('wolf_api_sandbox')) {
            return ['http://api', 'http://auth'];
        }

        return ['https://api.rollerlesloups.fr', 'https://auth.rollerlesloups.fr'];
    }

    /**
     * Client acting as the website (client_credentials token): public forms.
     */
    public static function create()
    {
        [$baseUri, $authBaseUri] = self::baseUris();

        $stack = \GuzzleHttp\HandlerStack::create();
        $stack->setHandler(new CurlHandler());
        $stack->push(self::addAuthHeader(TokenProvider::fromSettings($authBaseUri)));


        $client = new Client([
            'base_uri' => $baseUri,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'handler' => $stack,
        ]);
        return $client;
    }

    /**
     * Client acting as a signed-in user, with their own access token (OpenID
     * Connect login): the API only gives them their own data.
     */
    public static function createForUser(string $accessToken): Client
    {
        [$baseUri] = self::baseUris();

        return new Client([
            'base_uri' => $baseUri,
            'headers' => [
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer ' . $accessToken,
            ],
            'timeout' => 10,
        ]);
    }

    /**
     * Adds the access token of the website ("Authorization: Bearer"). When the
     * API answers 401 (token expired or revoked), gets a new token and sends
     * the request again, once.
     */
    public static function addAuthHeader(TokenProvider $tokens)
    {
        return function (callable $handler) use ($tokens) {
            return function (RequestInterface $request, array $options) use ($handler, $tokens) {
                $send = fn () => $handler($request->withHeader('Authorization', 'Bearer ' . $tokens->token()), $options);
                $retry = function () use ($send) {
                    TokenProvider::forget();
                    return $send();
                };

                return $send()->then(
                    fn (ResponseInterface $response) => $response->getStatusCode() === 401 ? $retry() : $response,
                    function ($reason) use ($retry) {
                        if ($reason instanceof RequestException && $reason->getResponse()?->getStatusCode() === 401) {
                            return $retry();
                        }
                        return Create::rejectionFor($reason);
                    },
                );
            };
        };
    }
}
