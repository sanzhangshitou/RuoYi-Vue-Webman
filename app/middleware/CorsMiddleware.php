<?php

declare(strict_types=1);

namespace app\middleware;

use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

final class CorsMiddleware implements MiddlewareInterface
{
    /**
     * @var list<string>
     */
    private array $allowedOrigins;

    public function __construct()
    {
        $this->allowedOrigins = array_values(array_map(
            'strval',
            (array) config('ruoyi.cors.allowed_origins', []),
        ));
    }

    public function process(Request $request, callable $handler): Response
    {
        $origin = $request->header('origin');
        if ($origin === null || $origin === '') {
            return $handler($request);
        }

        $allowed = in_array($origin, $this->allowedOrigins, true);
        if ($request->method() === 'OPTIONS') {
            return $allowed
                ? $this->withCors(response('', 204), $origin)
                : response('', 403);
        }

        if (!$allowed) {
            return response('', 403);
        }

        return $this->withCors($handler($request), $origin);
    }

    private function withCors(Response $response, string $origin): Response
    {
        $varyHeader = $response->getHeader('Vary');
        $vary = is_array($varyHeader) ? implode(',', $varyHeader) : (string) $varyHeader;
        $varyValues = $vary !== '' ? array_map('trim', explode(',', $vary)) : [];
        if (!in_array('Origin', $varyValues, true)) {
            $varyValues[] = 'Origin';
        }

        return $response->withHeaders([
            'Access-Control-Allow-Origin' => $origin,
            'Access-Control-Allow-Methods' => 'GET, POST, PUT, PATCH, DELETE, OPTIONS',
            'Access-Control-Allow-Headers' => 'Authorization, Content-Type, X-Requested-With, X-Request-Id',
            'Access-Control-Max-Age' => '86400',
            'Vary' => implode(', ', array_filter($varyValues)),
        ]);
    }
}
