<?php

declare(strict_types=1);

namespace Rasuvaeff\Yii3Idempotency\Tests;

use Nyholm\Psr7\ServerRequest;
use Rasuvaeff\Idempotency\CompositeScopeResolver;
use Rasuvaeff\Idempotency\RequestAttributeScopeResolver;
use Rasuvaeff\Idempotency\SharedKeyspaceScopeResolver;
use Rasuvaeff\Yii3Idempotency\ScopeResolverFactory;
use Testo\Assert;
use Testo\Codecov\Covers;
use Testo\Data\DataProvider;
use Testo\Test;

#[Test]
#[Covers(ScopeResolverFactory::class)]
final class ScopeResolverFactoryTest
{
    /**
     * The whole point of the fail-closed default: an application that never
     * decided how the keyspace is partitioned must not silently get one shared
     * by every caller.
     */
    #[DataProvider('unconfiguredCallerProvider')]
    public function refusesAnUnconfiguredCaller(array $config): void
    {
        try {
            ScopeResolverFactory::fromConfig($config);
            Assert::fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException $exception) {
            Assert::same(
                $exception->getMessage(),
                'rasuvaeff/yii3-idempotency: params key "callerAttribute" is required. '
                . 'Set it to the request attribute holding the authenticated principal (for example "user"), '
                . 'or to false to put every caller in one keyspace — only safe for a single-tenant deployment.',
            );
        }
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function unconfiguredCallerProvider(): iterable
    {
        yield 'no params at all' => [[]];
        yield 'explicit null' => [['callerAttribute' => null]];
        yield 'only other keys' => [['scope' => 'orders', 'anonymousCaller' => 'guest']];
    }

    public function namespacesByTheCallerAttribute(): void
    {
        $resolver = ScopeResolverFactory::fromConfig(['callerAttribute' => 'user', 'scope' => null]);

        Assert::instanceOf($resolver, RequestAttributeScopeResolver::class);
        Assert::same($resolver->resolve($this->request()->withAttribute('user', 'alice'))->name, 'caller:identity:alice');
        Assert::same($resolver->resolve($this->request())->name, 'caller:anonymous:anonymous');
    }

    public function honoursTheAnonymousName(): void
    {
        $resolver = ScopeResolverFactory::fromConfig([
            'callerAttribute' => 'user',
            'anonymousCaller' => 'guest',
            'scope' => null,
        ]);

        Assert::same($resolver->resolve($this->request())->name, 'caller:anonymous:guest');
    }

    public function falseIsTheSharedKeyspaceOptOut(): void
    {
        $resolver = ScopeResolverFactory::fromConfig(['callerAttribute' => false, 'scope' => null]);

        Assert::instanceOf($resolver, SharedKeyspaceScopeResolver::class);
    }

    public function theEndpointScopeIsAutoWhenTheKeyIsAbsent(): void
    {
        $resolver = ScopeResolverFactory::fromConfig(['callerAttribute' => 'user']);

        Assert::instanceOf($resolver, CompositeScopeResolver::class);
        Assert::same(
            $resolver->resolve((new ServerRequest('POST', '/api/orders'))->withAttribute('user', 'alice'))->name,
            '21:caller:identity:alice | 16:POST /api/orders',
        );
    }

    public function anExplicitAutoIsTheSameAsAnAbsentKey(): void
    {
        $resolver = ScopeResolverFactory::fromConfig(['callerAttribute' => false, 'scope' => 'auto']);

        Assert::same(
            $resolver->resolve(new ServerRequest('PUT', '/api/orders/7'))->name,
            '6:shared | 17:PUT /api/orders/7',
        );
    }

    public function aNamedScopeIsSharedByEveryEndpoint(): void
    {
        $resolver = ScopeResolverFactory::fromConfig(['callerAttribute' => false, 'scope' => 'orders']);

        Assert::same($resolver->resolve($this->request())->name, '6:shared | 6:orders');
        Assert::same($resolver->resolve(new ServerRequest('PUT', '/elsewhere'))->name, '6:shared | 6:orders');
    }

    #[DataProvider('nonStringProvider')]
    public function rejectsANonStringValue(array $config, string $key): void
    {
        try {
            ScopeResolverFactory::fromConfig($config);
            Assert::fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException $exception) {
            Assert::same(
                $exception->getMessage(),
                sprintf('rasuvaeff/yii3-idempotency: params key "%s" must be a string', $key),
            );
        }
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function nonStringProvider(): iterable
    {
        yield 'callerAttribute true' => [['callerAttribute' => true], 'callerAttribute'];
        yield 'callerAttribute number' => [['callerAttribute' => 1], 'callerAttribute'];
        yield 'anonymousCaller' => [['callerAttribute' => 'user', 'anonymousCaller' => 5], 'anonymousCaller'];
        yield 'scope' => [['callerAttribute' => 'user', 'scope' => false], 'scope'];
    }

    public function theAnonymousNameIsNotReadForTheSharedKeyspace(): void
    {
        $resolver = ScopeResolverFactory::fromConfig([
            'callerAttribute' => false,
            'anonymousCaller' => 'guest',
            'scope' => null,
        ]);

        Assert::same($resolver->resolve($this->request())->name, 'shared');
    }

    private function request(): ServerRequest
    {
        return new ServerRequest('POST', '/');
    }
}
