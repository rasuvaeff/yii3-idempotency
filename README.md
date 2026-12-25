# rasuvaeff/yii3-idempotency

[![Stable Version](https://img.shields.io/packagist/v/rasuvaeff/yii3-idempotency.svg?label=stable)](https://packagist.org/packages/rasuvaeff/yii3-idempotency)
[![Total Downloads](https://img.shields.io/packagist/dt/rasuvaeff/yii3-idempotency.svg)](https://packagist.org/packages/rasuvaeff/yii3-idempotency)
[![Build](https://img.shields.io/github/actions/workflow/status/rasuvaeff/yii3-idempotency/build.yml?branch=master)](https://github.com/rasuvaeff/yii3-idempotency/actions)
[![Static analysis](https://img.shields.io/badge/psalm-level-1-blue)](https://psalm.dev)
[![Coverage](https://img.shields.io/badge/coverage-100%25-brightgreen)](https://github.com/rasuvaeff/yii3-idempotency)
[![PHP](https://img.shields.io/packagist/dependency-v/rasuvaeff/yii3-idempotency/php)](https://packagist.org/packages/rasuvaeff/yii3-idempotency)
[![License](https://img.shields.io/packagist/l/rasuvaeff/yii3-idempotency.svg)](https://github.com/rasuvaeff/yii3-idempotency/blob/master/LICENSE.md)
[Русская версия](README.ru.md)

Yii3 config-plugin wiring for [`rasuvaeff/idempotency`](https://github.com/rasuvaeff/idempotency): DI definitions and `params` for the idempotency key middleware. The middleware itself, its storage contract and every class you reference in code live in `rasuvaeff/idempotency` (namespace `Rasuvaeff\Idempotency`).

> Using an AI coding assistant? [llms.txt](llms.txt) contains a compact API reference you can feed to the LLM.
> Projects using the [llm/skills](https://github.com/roxblnfk/skills) Composer plugin also get this package's agent skill synced into `.agents/skills/` automatically on install.

## Requirements

- PHP 8.3 – 8.6
- `rasuvaeff/idempotency` ^1.0
- `yiisoft/config` in the application
- A storage: `rasuvaeff/yii3-idempotency-db` or `rasuvaeff/yii3-idempotency-redis`, or your own `IdempotencyStorage` binding

## Installation

```bash
composer require rasuvaeff/yii3-idempotency rasuvaeff/yii3-idempotency-db
```

## Usage

### Configuration

```php
// config/params.php
return [
    'rasuvaeff/yii3-idempotency' => [
        'headerName' => 'Idempotency-Key',
        'policy' => 'pass_through', // or 'reject'
        'ttlSeconds' => 3600,
        'methods' => ['POST', 'PUT', 'PATCH'], // methods idempotency applies to
        // 3xx statuses cached like a success — for Post/Redirect/Get forms
        // answering 303. Default [] keeps the strict behaviour: any non-2xx
        // releases the claim. Only list redirects that mean "done".
        'cacheableRedirectStatuses' => [],
        // REQUIRED — the container refuses to build the middleware while this is null.
        // A request-attribute name: keys are namespaced by the principal found there.
        // false: every caller shares one keyspace — single-tenant deployments only.
        'callerAttribute' => 'user',
        'anonymousCaller' => 'anonymous', // namespace for requests carrying no principal
        'scope' => 'auto', // 'auto' — per "METHOD /path"; null — one namespace for every endpoint; any other string — explicit scope name
    ],
];
```

Add the middleware to the pipeline of the application:

```php
use Rasuvaeff\Idempotency\IdempotencyMiddleware;

// config/web/di/application.php, inside the middleware list
IdempotencyMiddleware::class,
```

### What the package binds

| DI key | Bound to |
|---|---|
| `HeaderIdempotencyKeyExtractor` | built with `headerName` |
| `IdempotencyKeyExtractor` | `HeaderIdempotencyKeyExtractor` |
| `IdempotencyScopeResolver` | built from `callerAttribute`, `anonymousCaller`, `scope` |
| `IdempotencyMiddleware` | built from the bindings above and the remaining params |

`IdempotencyStorage` is **not** bound here: exactly one source binds it — a storage package or the application. Installing both storage packages makes `yiisoft/config` fail on the duplicate key, which is the designed error.

Caching domain failures is off: the middleware is built without a `DomainFailureRenderer`. To turn it on, rebind `IdempotencyMiddleware` in your own `config/common/di/*.php` and pass it a renderer **and** a `DefaultFailureClassifier` with the classes that count as domain failures — see [Failure classification](https://github.com/rasuvaeff/idempotency#failure-classification). To take the key from somewhere else, rebind `IdempotencyKeyExtractor`; to namespace keys your own way, rebind `IdempotencyScopeResolver`.

### Caller scoping is mandatory

| `callerAttribute` | Result |
|---|---|
| `null` (shipped default) | The container throws: the application has not decided who a key belongs to |
| `'user'` | Keys are namespaced by the principal in that request attribute; requests without one share the `anonymousCaller` namespace |
| `false` | One keyspace for every caller. Safe only when a single principal can reach the middleware |

The middleware that puts the principal into the request attribute must run before `IdempotencyMiddleware`.

## Security

- A keyspace shared across clients lets one client replay another client's cached response, and the replay never enters the handler — never reaching its authorization checks. That is why `callerAttribute` has no working default.
- Everything else — which headers are never stored, what is cached, conflict answers — is the behaviour of the middleware: see the [security notes of `rasuvaeff/idempotency`](https://github.com/rasuvaeff/idempotency#security).

## Examples

See [`examples/`](examples/) for a runnable script.

## Development

```bash
make install
make build
make cs-fix
make test
make test-coverage
make mutation
make release-check
```

`make test-coverage` and `make mutation` bootstrap `pcov` inside the
`composer:2` container because the base image has no coverage driver.

## License

BSD-3-Clause. See [LICENSE.md](LICENSE.md).
