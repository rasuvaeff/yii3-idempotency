# rasuvaeff/yii3-idempotency

[![Stable Version](https://img.shields.io/packagist/v/rasuvaeff/yii3-idempotency.svg?label=stable)](https://packagist.org/packages/rasuvaeff/yii3-idempotency)
[![Total Downloads](https://img.shields.io/packagist/dt/rasuvaeff/yii3-idempotency.svg)](https://packagist.org/packages/rasuvaeff/yii3-idempotency)
[![Build](https://img.shields.io/github/actions/workflow/status/rasuvaeff/yii3-idempotency/build.yml?branch=master)](https://github.com/rasuvaeff/yii3-idempotency/actions)
[![Static analysis](https://img.shields.io/badge/psalm-level-1-blue)](https://psalm.dev)
[![Coverage](https://img.shields.io/badge/coverage-100%25-brightgreen)](https://github.com/rasuvaeff/yii3-idempotency)
[![PHP](https://img.shields.io/packagist/dependency-v/rasuvaeff/yii3-idempotency/php)](https://packagist.org/packages/rasuvaeff/yii3-idempotency)
[![License](https://img.shields.io/packagist/l/rasuvaeff/yii3-idempotency.svg)](https://github.com/rasuvaeff/yii3-idempotency/blob/master/LICENSE.md)
[English version](README.md)

Подключение [`rasuvaeff/idempotency`](https://github.com/rasuvaeff/idempotency) через config-plugin Yii3: определения DI и `params` для middleware ключа идемпотентности. Сам middleware, контракт хранилища и все классы, на которые вы ссылаетесь в коде, живут в `rasuvaeff/idempotency` (пространство имён `Rasuvaeff\Idempotency`).

> Using an AI coding assistant? [llms.txt](llms.txt) contains a compact API reference you can feed to the LLM.
> Projects using the [llm/skills](https://github.com/roxblnfk/skills) Composer plugin also get this package's agent skill synced into `.agents/skills/` automatically on install.

## Требования

- PHP 8.3 – 8.6
- `rasuvaeff/idempotency` ^1.0
- `yiisoft/config` в приложении
- Хранилище: `rasuvaeff/yii3-idempotency-db` или `rasuvaeff/yii3-idempotency-redis`, либо собственный биндинг `IdempotencyStorage`

## Установка

```bash
composer require rasuvaeff/yii3-idempotency rasuvaeff/yii3-idempotency-db
```

## Использование

### Конфигурация

```php
// config/params.php
return [
    'rasuvaeff/yii3-idempotency' => [
        'headerName' => 'Idempotency-Key',
        'policy' => 'pass_through', // или 'reject'
        'ttlSeconds' => 3600,
        'methods' => ['POST', 'PUT', 'PATCH'], // методы, к которым применяется идемпотентность
        // 3xx-статусы, кэшируемые как успех — для форм Post/Redirect/Get,
        // отвечающих 303. По умолчанию [] — строгое поведение: любой не-2xx
        // освобождает захват. Перечисляйте только редиректы, значащие «готово».
        'cacheableRedirectStatuses' => [],
        // ОБЯЗАТЕЛЬНО — пока здесь null, контейнер отказывается собирать middleware.
        // Имя атрибута запроса: ключи разделяются по принципалу, лежащему в нём.
        // false: все клиенты в одном пространстве ключей — только для одного арендатора.
        'callerAttribute' => 'user',
        'anonymousCaller' => 'anonymous', // пространство имён для запросов без принципала
        'scope' => 'auto', // 'auto' — по "METHOD /path"; null — одно пространство на все эндпоинты; любая другая строка — явное имя скоупа
    ],
];
```

Добавьте middleware в конвейер приложения:

```php
use Rasuvaeff\Idempotency\IdempotencyMiddleware;

// config/web/di/application.php, в списке middleware
IdempotencyMiddleware::class,
```

### Что биндит пакет

| Ключ DI | Чем связан |
|---|---|
| `HeaderIdempotencyKeyExtractor` | собирается с `headerName` |
| `IdempotencyKeyExtractor` | `HeaderIdempotencyKeyExtractor` |
| `IdempotencyScopeResolver` | собирается из `callerAttribute`, `anonymousCaller`, `scope` |
| `IdempotencyMiddleware` | собирается из биндингов выше и остальных параметров |

`IdempotencyStorage` здесь **не** биндится: его биндит ровно один источник — пакет хранилища или приложение. Установка обоих пакетов хранилищ валит `yiisoft/config` на дублирующемся ключе, и это задуманная ошибка.

Кэширование доменных ошибок выключено: middleware собирается без `DomainFailureRenderer`. Чтобы включить его, перебиндите `IdempotencyMiddleware` в своём `config/common/di/*.php` и передайте ему renderer **и** `DefaultFailureClassifier` с классами доменных ошибок — см. [классификацию ошибок](https://github.com/rasuvaeff/idempotency#failure-classification). Чтобы брать ключ из другого места, перебиндите `IdempotencyKeyExtractor`; чтобы разделять ключи по-своему — `IdempotencyScopeResolver`.

### Разделение по клиенту обязательно

| `callerAttribute` | Результат |
|---|---|
| `null` (значение из пакета) | Контейнер бросает исключение: приложение не решило, кому принадлежит ключ |
| `'user'` | Ключи разделяются по принципалу из этого атрибута запроса; запросы без него делят пространство `anonymousCaller` |
| `false` | Одно пространство ключей на всех. Безопасно, только если до middleware доходит один принципал |

Middleware, кладущий принципала в атрибут запроса, обязан стоять раньше `IdempotencyMiddleware`.

## Безопасность

- Пространство ключей, общее для клиентов, позволяет одному клиенту получить закэшированный ответ другого, причём повтор не входит в обработчик и не доходит до его проверок авторизации. Поэтому у `callerAttribute` нет рабочего значения по умолчанию.
- Всё остальное — какие заголовки не сохраняются, что кэшируется, ответы при конфликтах — поведение middleware: см. [раздел о безопасности `rasuvaeff/idempotency`](https://github.com/rasuvaeff/idempotency#security).

## Примеры

В [`examples/`](examples/) лежит исполняемый скрипт.

## Разработка

```bash
make install
make build
make cs-fix
make test
make test-coverage
make mutation
make release-check
```

`make test-coverage` и `make mutation` поднимают `pcov` внутри контейнера
`composer:2`: в базовом образе нет драйвера покрытия.

## Лицензия

BSD-3-Clause. См. [LICENSE.md](LICENSE.md).
