<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as BaseHandler;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * One error page per class: resources/views/errors/4xx.blade.php for every client error and 5xx.blade.php for every
 * server error (including maintenance during updates). Laravel would otherwise prefer its own 404, 500, 503 … views.
 * Registered in bootstrap/app.php.
 */
class Handler extends BaseHandler
{
    protected function getHttpExceptionView(HttpExceptionInterface $e): string
    {
        return $e->getStatusCode() >= 500 ? 'errors::5xx' : 'errors::4xx';
    }
}
