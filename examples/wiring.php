<?php

declare(strict_types=1);

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Psr\Clock\ClockInterface;
use Rasuvaeff\Idempotency\HeaderIdempotencyKeyExtractor;
use Rasuvaeff\Idempotency\IdempotencyMiddleware;
use Rasuvaeff\Idempotency\IdempotencyScopeResolver;
use Rasuvaeff\Idempotency\InMemoryIdempotencyStorage;

require dirname(__DIR__) . '/vendor/autoload.php';

/**
 * What the Yii3 container does with this package: load `config/di.php` with the
 * merged params and call the definitions.
 *
 * @param array<string, mixed> $config
 *
 * @return array<string, mixed>
 */
$definitions = static function (array $config): array {
    $params = ['rasuvaeff/yii3-idempotency' => $config];

    return require dirname(__DIR__) . '/config/di.php';
};

// 1. The shipped default: nobody decided who a key belongs to.
try {
    $definitions([])[IdempotencyScopeResolver::class]();
} catch (InvalidArgumentException $exception) {
    echo 'unconfigured: ', strtok($exception->getMessage(), '.'), "\n";
}

// 2. Keys namespaced by the authenticated principal and by the endpoint.
$wired = $definitions(['callerAttribute' => 'user', 'policy' => 'reject', 'ttlSeconds' => 60]);
$resolver = $wired[IdempotencyScopeResolver::class]();
$request = (new ServerRequest('POST', '/api/orders'))->withAttribute('user', 'alice');
echo 'scope: ', $resolver->resolve($request)->name, "\n";

// 3. The middleware, built the way the container would build it.
$clock = new class implements ClockInterface {
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable();
    }
};
$middleware = $wired[IdempotencyMiddleware::class](
    new HeaderIdempotencyKeyExtractor(),
    new InMemoryIdempotencyStorage($clock),
    new Psr17Factory(),
    $clock,
    $resolver,
);
echo 'middleware: ', $middleware::class, "\n";
