<?php
namespace Roolith\Route;

use Roolith\Route\HttpConstants\HttpResponseCode;
use Roolith\Route\Interfaces\NextMiddlewareInterface;

/**
 * Convenience base class for next()-style middleware.
 *
 * Implements NextMiddlewareInterface and provides protected response helpers
 * (toResponse, redirect, json, html, abort) so middleware does not have to
 * manually construct Response instances or unwrap mixed $next($request) values.
 * Implement NextMiddlewareInterface directly when you prefer a pure contract.
 *
 * Example:
 *   final class AuthMiddleware extends NextMiddleware
 *   {
 *       public function process(Request $request, callable $next): mixed
 *       {
 *           if (!$request->get('auth')) {
 *               return $this->redirect('/login');
 *           }
 *
 *           return $this->toResponse($next($request))
 *               ->setHeader('X-Auth-Checked', '1');
 *       }
 *   }
 */
abstract class NextMiddleware implements NextMiddlewareInterface
{
    /**
     * Status code sent when process() returns false without calling $next.
     *
     * @var int
     */
    public int $status_code = HttpResponseCode::FORBIDDEN;

    /**
     * Process the request and optionally delegate to the next handler.
     *
     * @param Request $request Current request.
     * @param callable $next Next handler: fn(Request $request): mixed.
     * @return mixed False to block, Response or controller-like value otherwise.
     */
    abstract public function process(Request $request, callable $next): mixed;

    /**
     * Normalize any downstream return value into a Response instance.
     *
     * @param mixed $result Value returned by $next($request) or a handler.
     * @return Response
     */
    protected function toResponse(mixed $result): Response
    {
        if ($result instanceof Response) {
            return $result;
        }

        $response = new Response();
        $response->renderBody($result);

        return $response;
    }

    /**
     * Build a redirect Response without emitting headers immediately.
     *
     * @param string $url Target URL.
     * @param int $status HTTP redirect status code.
     * @return Response
     */
    protected function redirect(string $url, int $status = HttpResponseCode::MOVED_TEMPORARILY): Response
    {
        $response = new Response();
        $response->setStatusCode($status);
        $response->redirect($url);

        return $response;
    }

    /**
     * Build a JSON Response with the given status code.
     *
     * @param mixed $data Payload to encode as JSON.
     * @param int $status HTTP status code.
     * @return Response
     */
    protected function json(mixed $data, int $status = HttpResponseCode::OK): Response
    {
        $response = new Response();
        $response->setStatusCode($status);

        if (is_array($data) || is_object($data)) {
            $response->renderBody($data);

            return $response;
        }

        $encoded = json_encode($data);
        if ($encoded === false) {
            throw new \RuntimeException('JSON encoding failed: ' . json_last_error_msg());
        }

        $response->setHeaderJson()->renderBody($encoded);

        return $response;
    }

    /**
     * Build an HTML Response with the given status code.
     *
     * @param string $content HTML body content.
     * @param int $status HTTP status code.
     * @return Response
     */
    protected function html(string $content, int $status = HttpResponseCode::OK): Response
    {
        $response = new Response();
        $response->setStatusCode($status)->renderBody($content);

        return $response;
    }

    /**
     * Build an error/abort Response with the given status code and message.
     *
     * @param int $status HTTP status code.
     * @param string $message Optional response body message.
     * @return Response
     */
    protected function abort(int $status = HttpResponseCode::FORBIDDEN, string $message = ''): Response
    {
        return $this->html($message, $status);
    }
}
