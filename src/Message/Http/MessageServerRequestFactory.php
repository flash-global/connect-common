<?php

namespace Fei\Service\Connect\Common\Message\Http;

use Laminas\Diactoros\ServerRequestFactory as Base;
use Laminas\Diactoros\ServerRequestFilter\FilterServerRequestInterface;
use Laminas\Diactoros\UriFactory;
use Psr\Http\Message\ServerRequestInterface;
use UnexpectedValueException;

/**
 * Class ProfileAssociationRequestFactory
 *
 * @package Fei\Service\Connect\Client\Message
 */
class MessageServerRequestFactory extends Base
{
    /**
     * {@inheritdoc}
     */
    public static function fromGlobals(
        ?array $server = null,
        ?array $query = null,
        ?array $body = null,
        ?array $cookies = null,
        ?array $files = null,
        ?FilterServerRequestInterface $requestFilter = null
    ): ServerRequestInterface {
        $server  = \Laminas\Diactoros\normalizeServer(
            $server ?: $_SERVER,
            is_callable('apache_request_headers') ? 'apache_request_headers' : null
        );
        $files   = \Laminas\Diactoros\normalizeUploadedFiles($files ?: $_FILES);
        $headers = \Laminas\Diactoros\marshalHeadersFromSapi($server);

        $request = new MessageServerRequest(
            $server,
            $files,
            UriFactory::createFromSapi($server, $headers),
            \Laminas\Diactoros\marshalMethodFromSapi($server),
            'php://input',
            $headers,
            $cookies ?: $_COOKIE,
            $query ?: $_GET,
            $body ?: $_POST,
            static::marshalProtocolVersion($server)
        );

        if ($requestFilter) {
            return $requestFilter($request);
        }

        // Same result as with zend-diactoros 1.x: "X-Forwarded-Proto: https" forces the https scheme
        if ('https' === strtolower($request->getHeaderLine('x-forwarded-proto'))) {
            $request = $request->withUri($request->getUri()->withScheme('https'), true);
        }

        return $request;
    }

    /**
     * {@inheritdoc}
     *
     * @codeCoverageIgnore
     * _Reimplemented_ this static method due to the private visibility
     */
    protected static function marshalProtocolVersion(array $server)
    {
        if (! isset($server['SERVER_PROTOCOL'])) {
            return '1.1';
        }

        if (! preg_match('#^(HTTP/)?(?P<version>[1-9]\d*(?:\.\d)?)$#', $server['SERVER_PROTOCOL'], $matches)) {
            throw new UnexpectedValueException(
                sprintf(
                    'Unrecognized protocol version (%s)',
                    $server['SERVER_PROTOCOL']
                )
            );
        }

        return $matches['version'];
    }
}
