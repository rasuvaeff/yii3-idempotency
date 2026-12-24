<?php

declare(strict_types=1);

namespace Rasuvaeff\Yii3Idempotency;

use Rasuvaeff\Idempotency\CompositeScopeResolver;
use Rasuvaeff\Idempotency\IdempotencyScope;
use Rasuvaeff\Idempotency\IdempotencyScopeResolver;
use Rasuvaeff\Idempotency\RequestAttributeScopeResolver;
use Rasuvaeff\Idempotency\RequestTargetScopeResolver;
use Rasuvaeff\Idempotency\SharedKeyspaceScopeResolver;

/**
 * Builds the scope resolver `config/di.php` binds, from the package params.
 *
 * @internal
 */
final readonly class ScopeResolverFactory
{
    private const string AUTO_SCOPE = 'auto';

    private const string CALLER_REQUIRED = 'rasuvaeff/yii3-idempotency: params key "callerAttribute" is required. Set it to the request attribute holding the authenticated principal (for example "user"), or to false to put every caller in one keyspace — only safe for a single-tenant deployment.';

    private function __construct() {}

    /**
     * @param array<array-key, mixed> $config the `rasuvaeff/yii3-idempotency` params
     */
    public static function fromConfig(array $config): IdempotencyScopeResolver
    {
        $caller = $config['callerAttribute'] ?? null;

        // Fail closed. A keyspace shared by every caller lets one client replay
        // another client's cached response, and the replay path never reaches
        // the handler's authorization checks — so the choice is made here,
        // explicitly, or the container refuses to build the middleware.
        if ($caller === null) {
            throw new \InvalidArgumentException(self::CALLER_REQUIRED);
        }

        $anonymous = $config['anonymousCaller'] ?? RequestAttributeScopeResolver::DEFAULT_ANONYMOUS;

        $resolvers = [
            $caller === false
                ? new SharedKeyspaceScopeResolver()
                : new RequestAttributeScopeResolver(
                    attribute: self::text($caller, 'callerAttribute'),
                    anonymous: self::text($anonymous, 'anonymousCaller'),
                ),
        ];

        // `array_key_exists`, not `??`: `'scope' => null` is the documented way
        // to turn the endpoint dimension off, and `??` would read it as absent
        // and silently put 'auto' back.
        /** @var mixed $scope */
        $scope = \array_key_exists('scope', $config) ? $config['scope'] : self::AUTO_SCOPE;

        if ($scope === self::AUTO_SCOPE) {
            $resolvers[] = new RequestTargetScopeResolver();
        } elseif ($scope !== null) {
            $resolvers[] = new IdempotencyScope(self::text($scope, 'scope'));
        }

        return \count($resolvers) === 1 ? $resolvers[0] : new CompositeScopeResolver(...$resolvers);
    }

    private static function text(mixed $value, string $key): string
    {
        if (!\is_string($value)) {
            throw new \InvalidArgumentException(
                sprintf('rasuvaeff/yii3-idempotency: params key "%s" must be a string', $key),
            );
        }

        return $value;
    }
}
