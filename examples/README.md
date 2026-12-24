# Examples

| Script | Shows | Needs server? |
|---|---|---|
| `wiring.php` | Loading the package `config/di.php` with application params and building the middleware; the fail-closed `callerAttribute` | No |

The script loads `vendor/autoload.php`, so a clean checkout needs dependencies
installed first:

```bash
make install
# or
docker run --rm -v "$PWD":/app -w /app composer:2 composer install
```

Run with Docker:

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 php examples/wiring.php
```
