---
name: rasuvaeff-yii3-idempotency
description: >-
  Wire the idempotency key middleware into a Yii3 application with
  rasuvaeff/yii3-idempotency — the config-plugin DI definitions and params
  (callerAttribute, scope, policy, ttlSeconds, headerName) for
  rasuvaeff/idempotency. Use when configuring, reviewing or debugging the
  middleware's Yii3 wiring, a container error about callerAttribute, or a
  duplicate IdempotencyStorage binding, in a project that has this package
  installed.
---

# rasuvaeff/yii3-idempotency

Yii3 config-plugin wiring for `rasuvaeff/idempotency`. The middleware and every
class used in code live in `Rasuvaeff\Idempotency`; that package ships its own
skill (`rasuvaeff-idempotency`) for the middleware's behaviour.

## Rules

1. **Set `callerAttribute`.** It ships as `null` and the container throws until
   it is a request-attribute name (the authenticated principal, e.g. `'user'`)
   or `false` (one shared keyspace — single-tenant only). The middleware that
   fills the attribute must run before `IdempotencyMiddleware`.
2. **One storage binding.** Install exactly one of
   `rasuvaeff/yii3-idempotency-db` / `rasuvaeff/yii3-idempotency-redis`, or
   bind `IdempotencyStorage` in the application. Two vendor packages binding
   it is a `yiisoft/config` `Duplicate key` error by design.
3. **Import from `Rasuvaeff\Idempotency`.** `Rasuvaeff\Yii3Idempotency` holds
   only an internal factory since 3.0.
4. **Tune through params, replace through DI.** Params key
   `rasuvaeff/yii3-idempotency`: `headerName`, `policy`, `ttlSeconds`,
   `methods`, `cacheableRedirectStatuses`, `callerAttribute`,
   `anonymousCaller`, `scope` (`'auto'`, `null` or a name). Rebind
   `IdempotencyKeyExtractor` / `IdempotencyScopeResolver` to replace them.

## Canonical usage

```php
// config/common/params.php
'rasuvaeff/yii3-idempotency' => [
    'callerAttribute' => 'user',
    'policy' => 'reject',
],

// middleware pipeline
\Rasuvaeff\Idempotency\IdempotencyMiddleware::class,
```

## Full API

`vendor/rasuvaeff/yii3-idempotency/llms.txt` for the wiring,
`vendor/rasuvaeff/idempotency/llms.txt` for the middleware.
