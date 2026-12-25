# Upgrade to 3.1

`composer update` moves the family together: `rasuvaeff/idempotency` 1.0, and
`rasuvaeff/yii3-idempotency-db` 4.2 or `rasuvaeff/yii3-idempotency-redis` 2.1.
The `params` keys do not change. What does:

| If you | Then |
|---|---|
| set `policy` to `reject` | A request without a key still gets 400, now with a JSON body |
| rebound `IdempotencyMiddleware` with a `DomainFailureRenderer` | **Nothing is cached until you declare the classes**: pass `failureClassifier: new DefaultFailureClassifier([PaymentDeclined::class => FailureKind::Domain])`. Every `\Exception` used to count |
| rebound `IdempotencyKeyExtractor` to `PayloadIdempotencyKeyExtractor` | A missing key is answered 400 instead of throwing `MissingKeyException` |
| used `ScopedIdempotencyKeyExtractor` or `new RequestAttributeScopeResolver()` without arguments | See UPGRADE.md of `rasuvaeff/idempotency` |

Stored records are replayed as before.

# Upgrade to 3.0

The middleware moved to the framework-agnostic package `rasuvaeff/idempotency`.
This package now holds only the Yii3 configuration and requires the new one.

1. Upgrade to 2.3.3 first if you are on an older version (see below for 2.0).
2. Raise the whole family in one update — the new core conflicts with the old
   versions:

   | Package | Version |
   |---|---|
   | `rasuvaeff/yii3-idempotency` | `^3.0` |
   | `rasuvaeff/yii3-idempotency-db` | `^4.0` |
   | `rasuvaeff/yii3-idempotency-redis` | `^2.0` |

3. Replace the namespaces in application code, configuration and tests. There
   are no class aliases.

   | Before | After |
   |---|---|
   | `Rasuvaeff\Yii3Idempotency\*` | `Rasuvaeff\Idempotency\*` |
   | `Rasuvaeff\Yii3IdempotencyRedis\*` | `Rasuvaeff\IdempotencyRedis\*` |

   `Rasuvaeff\Yii3IdempotencyDb\*` keeps its name.

Nothing else changes: the params keys, the DI keys this package binds, the
database table and the Redis hashes are the same, and records stored before the
upgrade are replayed after it.

Two behaviour changes are described in `CHANGELOG.md`: the 409 for a handler
that outlived its claim, and strict types for three params.

# Upgrade to 2.0

One breaking change in 2.0.0 requires action, plus two behaviour changes that
may surface in your application.

## Idempotency keys are namespaced by the caller (required)

An idempotency key used to be global: a client that knew or guessed another
client's key and reproduced its payload got the other client's cached response
replayed — without ever entering the handler's authorization checks — and could
occupy someone else's key for the whole TTL.

In 2.0 the middleware partitions keys per caller:

- `IdempotencyMiddleware::__construct()` takes a new **required**
  `IdempotencyScopeResolver $scopeResolver`. The container refuses to build the
  middleware until you decide.
- The shipped default wiring reads the authenticated principal from a request
  attribute (`callerAttribute`, default `user`). Requests with no principal fall
  into the shared `anonymous` namespace.
- To restore the 1.x one-keyspace-for-everyone behaviour (single tenant, single
  trusted client), set **both** `'callerAttribute' => false` and `'scope' => null`
  in `config/common/params.php`.
- Endpoint namespacing (`scope: 'auto'`, "METHOD /path") is applied on top of the
  caller; set `'scope' => null` for one namespace across endpoints.

**Action:** set `callerAttribute` to the request attribute that carries your
authenticated user id after authentication middleware runs.

```php
// config/common/params.php
'rasuvaeff/yii3-idempotency' => [
    'callerAttribute' => 'user', // or false + scope: null for the 1.x behaviour
],
```

Existing stored records become unreachable under the new scoped keys. The table
is a TTL cache, so they simply expire — no migration needed.

## Response header capture is filtered

`Set-Cookie`, `Date` and hop-by-hop headers are no longer captured nor replayed.
If you relied on replaying them (you almost certainly did not want to), provide a
custom capture path. Additional exclusions can be added via
`additionalExcludedResponseHeaders`; the built-in deny-list cannot be disabled.

## Malformed keys answer 400

`Idempotency-Key: foo bar` now produces a 400 response instead of an unhandled
exception. Clients sending malformed keys will start seeing 400s — which is the
contract working as intended.
