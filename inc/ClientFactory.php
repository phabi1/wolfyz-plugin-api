<?php

namespace Wolf\Api;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\CurlHandler;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;

class ClientFactory
{
    public static function create()
    {
        $sandbox = (bool) get_option('wolf_api_sandbox');

        if ($sandbox) {
            $baseUri = 'http://api';
        } else {
            $baseUri = 'https://api.rollerlesloups.fr';
        }

        $stack = \GuzzleHttp\HandlerStack::create();
        $stack->setHandler(new CurlHandler());
        $stack->push(self::addAuthHeader());


        $client = new Client([
            'base_uri' => $baseUri,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'handler' => $stack,
        ]);
        return $client;
    }

    public static function addAuthHeader()
    {
        return function (callable $handler) {
            $apiKey = get_option('wolf_api_key');
            return function (RequestInterface$request, array $options) use ($handler, $apiKey) {
                $request = $request->withHeader('X-Api-Key', $apiKey);
                return $handler($request, $options);
            };
        };
    }
}