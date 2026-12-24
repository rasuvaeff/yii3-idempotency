<?php

declare(strict_types=1);

use Psr\Clock\ClockInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Rasuvaeff\Idempotency\HeaderIdempotencyKeyExtractor;
use Rasuvaeff\Idempotency\IdempotencyKeyExtractor;
use Rasuvaeff\Idempotency\IdempotencyMiddleware;
use Rasuvaeff\Idempotency\IdempotencyPolicy;
use Rasuvaeff\Idempotency\IdempotencyScopeResolver;
use Rasuvaeff\Idempotency\IdempotencyStorage;
use Rasuvaeff\Yii3Idempotency\ScopeResolverFactory;

/** @var array $params */

return [
    HeaderIdempotencyKeyExtractor::class => [
        '__construct()' => [
            'headerName' => $params['rasuvaeff/yii3-idempotency']['headerName'] ?? 'Idempotency-Key',
        ],
    ],
    IdempotencyKeyExtractor::class => HeaderIdempotencyKeyExtractor::class,
    // Fails closed: without `callerAttribute` the container refuses to build
    // the middleware. See ScopeResolverFactory.
    IdempotencyScopeResolver::class => static fn (): IdempotencyScopeResolver => ScopeResolverFactory::fromConfig(
        (array) ($params['rasuvaeff/yii3-idempotency'] ?? []),
    ),
    IdempotencyMiddleware::class => static fn (
        IdempotencyKeyExtractor $keyExtractor,
        IdempotencyStorage $storage,
        ResponseFactoryInterface $responseFactory,
        ClockInterface $clock,
        IdempotencyScopeResolver $scopeResolver,
    ): IdempotencyMiddleware => new IdempotencyMiddleware(
        keyExtractor: $keyExtractor,
        storage: $storage,
        responseFactory: $responseFactory,
        clock: $clock,
        scopeResolver: $scopeResolver,
        policy: IdempotencyPolicy::fromConfigValue(
            $params['rasuvaeff/yii3-idempotency']['policy'] ?? 'pass_through',
        ),
        ttlSeconds: (int) ($params['rasuvaeff/yii3-idempotency']['ttlSeconds'] ?? 3600),
        methods: $params['rasuvaeff/yii3-idempotency']['methods'] ?? ['POST', 'PUT', 'PATCH'],
        cacheableRedirectStatuses: $params['rasuvaeff/yii3-idempotency']['cacheableRedirectStatuses'] ?? [],
    ),
];
