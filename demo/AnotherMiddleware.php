<?php
namespace Demo;

use Roolith\Route\Interfaces\NextMiddlewareInterface;
use Roolith\Route\Request;
use Roolith\Route\Response;

class AnotherMiddleware implements NextMiddlewareInterface
{
    private $isUserAuthorized = true;

    public function process(Request $request, callable $next): mixed
    {
        if ($this->isUserAuthorized) {
            $result = $next($request);
            
            if ($result instanceof Response) {
                return $result->setHeader('X-Auth-Checked', '1');
            }

            $wrapped = new Response();
            $wrapped->setHeader('X-Auth-Checked', '1');
            $wrapped->renderBody((string) $result);

            return $wrapped;
        }

        $response = new Response();
        $response->errorResponse("You are not authorized");
        // $redirect->redirect('/login');

        return $response;
    }
}
