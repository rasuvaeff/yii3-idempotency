# AGENTS.md — yii3-idempotency

Guidance for AI agents working on this package. Read before changing code.

## What this is

The Yii3 config-plugin wiring for `rasuvaeff/idempotency`: `config/di.php`,
`config/params.php` and one internal class, `ScopeResolverFactory`, which turns
the params into the scope resolver. Since 3.0 the middleware, the storage
contract and every public class live in `rasuvaeff/idempotency`
(`Rasuvaeff\Idempotency`); this package has no public PHP API.

Namespace: `Rasuvaeff\Yii3Idempotency` (internal only).

## Golden rules

1. **Verification is mandatory.** Never claim "done" without a fresh green
   `composer build`. "Should work" does not count.
2. **No suppressions.** No `@psalm-suppress`, no baseline. Fix the root cause.
3. **The wiring fails closed.** `callerAttribute` ships as `null` and
   `ScopeResolverFactory` throws on it, so the container refuses to build the
   middleware until the application decides who a key belongs to. A keyspace
   shared across clients lets one client replay another client's cached
   response without entering the handler's authorization checks. Never give
   `callerAttribute` a working default.
4. **Never bind `IdempotencyStorage` here.** Exactly one vendor may define a DI
   key: the storage packages bind it. Binding it in this package makes
   `yiisoft/config` fail with `Duplicate key` as soon as a storage is installed.
5. **Preserve the contract.** The contract of this package is the params key
   `rasuvaeff/yii3-idempotency`, its keys and the DI keys it binds. Update
   README **and `README.ru.md`** + tests with any change to them.

## Commands

No PHP/Composer on the host — run in Docker via the `composer:2` image.

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 composer build
docker run --rm -v "$PWD":/app -w /app composer:2 composer cs:fix
docker run --rm -v "$PWD":/app -w /app composer:2 composer psalm
docker run --rm -v "$PWD":/app -w /app composer:2 composer test
docker run --rm -v "$PWD":/app -w /app composer:2 composer release-check
```

Or with Make:

```bash
make build
make cs-fix
make psalm
make test
make test-coverage
make mutation
make release-check
```

`composer.lock` is gitignored (library).
`make test-coverage` and `make mutation` bootstrap `pcov` inside the
`composer:2` container because the base image has no coverage driver.

## Invariants & gotchas

- `config/di.php` and `config/params.php` are covered by neither cs, psalm nor
  mutation testing. Logic belongs in `ScopeResolverFactory`; the config files
  only pass params through. `tests/Integration/ConfigWiringTest.php` loads
  `config/di.php` for real.
- `'scope' => null` turns the endpoint dimension off. The factory reads it with
  `array_key_exists`, not `??`: `??` would read `null` as absent and silently
  put `'auto'` back.
- `callerAttribute`, `anonymousCaller` and `scope` must be strings (or the
  documented `false` / `null`); anything else throws instead of being cast.
- The params key is `rasuvaeff/yii3-idempotency` and must not be renamed —
  applications configure the middleware under it.
- Family check, whenever `config/` or a constraint between the family members
  changes: `bin/config-merge-harness yii3-idempotency yii3-idempotency-db` and
  `bin/config-merge-harness yii3-idempotency yii3-idempotency-redis` from the
  monorepo root.
- Code: `declare(strict_types=1)`, `final readonly class`, `#[\Override]`,
  explicit types.
- `examples/` is part of the public contract: keep scripts runnable and update
  `examples/README.md` when example usage changes.
- **CI steps live in [`rasuvaeff/ci`](https://github.com/rasuvaeff/ci).** The
  workflows here keep the jobs, their names and the PHP matrix, and call
  `rasuvaeff/ci/<action>@v1`. Fix a step there, not here. Job names are
  required checks and `release.yml` looks them up: do not rename them. Any
  other `uses:` must reference a 40-char commit SHA with a `# vN` comment.
  Verify with `zizmor --persona=auditor .github/`.

## When you finish

- Update `README.md` **and `README.ru.md`** (and `examples/` if usage changed);
  update `CHANGELOG.md` when releasing.
- Re-run `composer build`; if the change affects the params or the release
  process, also run `make release-check`. Paste the output.
