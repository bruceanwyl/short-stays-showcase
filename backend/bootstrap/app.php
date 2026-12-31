<?php

use App\Exceptions\ApiExceptions;
use App\Http\Middleware\ApiJsonMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(fn (Middleware $middleware) => $middleware->api(prepend: [ApiJsonMiddleware::class]))->withExceptions(ApiExceptions::register(...))->create();
