# Snowflake PHP

[English](../../../README.md) · [简体中文](../../../README.zh-CN.md) · [한국어](../ko/README.md) · [Русский](../ru/README.md) · [Deutsch](../de/README.md) · [Français](../fr/README.md) · [Español](../es/README.md) · [Português](../pt/README.md) · [हिन्दी](../hi/README.md) · [العربية](../ar/README.md) · [বাংলা](../bn/README.md) · [Bahasa Indonesia](../id/README.md) · [日本語](../ja/README.md)

![تميمة مشروع Snowflake PHP — ندفة ثلج مبتسمة](../img/ar/pet.svg)

*التميمة تُشحن مع الكود أيضًا — `echo Snowflake::MASCOT;` يطبعها في أي طرفية.*

مولّد معرّفات فريدة موزّعة مبني على خوارزمية Snowflake من Twitter، متوافق مع Laravel وYii2 وYii3 وWebman وThinkPHP وHyperf.

## نبذة عامة

يولّد Snowflake PHP معرّفات فريدة عالميًا بحجم 64 بت ومرتّبة (k-ordered) دون الحاجة إلى منسّق مركزي. يتكوّن كل ID من طابع زمني ومعرّف datacenter ومعرّف worker ورقم تسلسلي — ما يتيح أكثر من مليون معرّف في الثانية بكثير لكل عقدة دون أي رحلة ذهاب وعودة إلى قاعدة البيانات.

أبرز الميزات:

- **PHP خالص بلا أي اعتماديات** — لا حاجة إلى إضافات (extensions) أو خدمات خارجية
- **محلّلات تسلسل قابلة للتوصيل** — ثلاث استراتيجيات مدمجة (متتابعة وعشوائية ومدعومة بـ Redis)، أو استخدم استراتيجيتك الخاصة
- **توزيع مرن للبتات** — عدّل بتات الطابع الزمني/الـ worker/الـ datacenter/التسلسل بما يناسب حجمك
- **تحمّل انحراف الساعة** — نافذة تسامح قابلة للضبط لتعديلات NTP
- **مستقلّ عن أطر العمل** — محوّلات من الدرجة الأولى لـ Laravel وYii2 وYii3 وThinkPHP وWebman وHyperf، أو PHP خالص بلا أي container على الإطلاق
- **تحليل الـ ID** — فكّك المعرّفات المولّدة إلى مكوّناتها: الطابع الزمني والعقدة والتسلسل

## بنية المشروع

```text
snowflake-php/
├── src/
│   ├── Snowflake.php                       # Core: config, bit layout, id(), parseId()
│   ├── Mascot.php                          # Terminal ASCII mascot expressions
│   ├── Contracts/
│   │   └── SequenceResolver.php            # Sequence strategy interface
│   ├── Resolvers/
│   │   ├── SequentialSequenceResolver.php  # Default: 0..max per millisecond
│   │   ├── RandomSequenceResolver.php      # Random start per millisecond
│   │   └── RedisSequenceResolver.php       # Shared counter for multi-process nodes
│   ├── Exceptions/
│   │   ├── SnowflakeException.php          # Base exception
│   │   ├── ClockDriftException.php
│   │   ├── TimestampOverflowException.php
│   │   ├── InvalidWorkerIdException.php
│   │   └── InvalidDatacenterIdException.php
│   └── Adapters/                           # Framework integrations
│       ├── Laravel/                        # ServiceProvider + Facade + config
│       ├── ThinkPHP/                       # Service + Facade + config
│       ├── Hyperf/                         # ConfigProvider + config
│       ├── Webman/                         # config/app.php
│       ├── Yii2/                           # config/snowflake.php
│       ├── Yii3/                           # config/params.php + di.php (auto-merged)
│       └── Psr11/SnowflakeFactory.php      # Any PSR-11 container, no interface dependency
├── config/snowflake.php                    # Reference configuration with comments
├── tests/
│   ├── bootstrap.php                       # Loads the autoloader, prints the mascot
│   └── *Test.php                           # PHPUnit test suite
├── docs/
│   ├── i18n/                               # Translated READMEs + localized diagrams
│   │   ├── README.md                       # Language index
│   │   ├── img/<lang>/                     # Generated SVGs (13 languages)
│   │   └── <lang>/README.md                # One translated README per language
│   ├── pet-expressions/                    # 12 animated SVG mascot forms
│   ├── examples/plain-php.php              # Runnable no-framework example
│   ├── social-preview.svg                  # GitHub social card source
│   ├── social-preview.png                  # 1280×640 GitHub social preview
│   └── *.png                               # Sponsor images
├── scripts/
│   ├── generate-diagrams.py                # Builds docs/i18n/img/<lang>/*.svg
│   ├── benchmark.php                       # Reproducible throughput benchmark
│   ├── phpstan/stubs/                      # Framework stubs for static analysis
│   └── i18n/labels.<lang>.json             # Diagram strings, one file per language
├── phpstan.neon.dist                       # Level 8 static analysis config
└── .github/workflows/                      # ci.yml (PHP 8.0–8.6), release.yml
```

## البنية المعمارية

![Architecture](../img/ar/architecture.svg)

أربع طبقات، والاعتماديات تتجه في اتجاه واحد فقط:

- **طبقة التطبيق** — تطبيقك المبني على Laravel / Yii2 / Yii3 / Webman / ThinkPHP / Hyperf، أو أي container يدعم PSR-11، أو PHP خالص؛ لا يطلب سوى نسخة `Snowflake`.
- **طبقة المحوّلات** — محوّل واحد لكل إطار عمل، بالإضافة إلى مصنع (factory) مستقلّ عن الـ container يدعم PSR-11. يسجّل كل منها نسخة مشتركة واحدة، ويرفق معه ملف إعدادات قابلًا للنشر.
- **الطبقة الأساسية** — `Snowflake` هي الفئة الوحيدة ذات الحالة: تتحقق من الإعدادات، وتحسب مسبقًا إزاحات البتات وبتات العقدة الثابتة، وتولّد المعرّفات ثم تعيد تحليلها.
- **العقود والمحلّلات** — `SequenceResolver` هو نقطة التوسّع. تفوّض النواة إليه كل تخصيص للتسلسل، لذا يمكن تبديل استراتيجية التسلسل دون المساس بالمولّد.
- **الجوانب المتقاطعة** — تسلسل هرمي دلالي للاستثناءات، بالإضافة إلى ملف إعدادات واحد مشروح بالمعلّقات تشترك فيه كل المحوّلات.

## تصميم الميزات

![Feature design](../img/ar/features.svg)

تتوزّع الميزات على ثلاثة نطاقات: **النواة** (التوليد، توزيع البتات، التحليل)، و**التوسّع** (محلّلات قابلة للتوصيل، معالجة انحراف الساعة، محوّلات أطر العمل)، و**الهندسة** (تحقّق صارم من الإعدادات، استثناءات دلالية، اختبارات وأتمتة الإصدارات).

## دورة حياة الـ ID

![ID lifecycle](../img/ar/lifecycle.svg)

كل استدعاء لـ `id()` يمرّ بالمسار نفسه:

1. اقرأ الساعة وتحقق من الارتداد إلى الخلف — يُتسامح معه حتى `clock_tolerance_ms`؛ وما يتجاوزه يحسمه `clock_drift_strategy`: إما الانتظار حتى تلحق الساعة (`'wait'`) أو رفض التوليد (`'throw'`).
2. حوّله إلى إزاحة عن الـ epoch وارفض الإزاحات السالبة أو التي تجاوزت حدّ الطابع الزمني.
3. اطلب من محلّل التسلسل الخانة التالية في هذه الميلي ثانية؛ وعند استهلاك الخانات الـ 4096 كلها، انتظر (spin) حتى الميلي ثانية التالية وأعد المحاولة مرة واحدة.
4. جمّع `(offset << timestampShift) | fixedBits | sequence`، ثم قدّم `lastTimestamp`، وأعد الـ ID.

حالة النسخة (`lastTimestamp` مع مؤشّر المحلّل) تبقى في الذاكرة ولا تُشارك أبدًا بين العمليات أو الـ coroutines.

## المتطلبات

- PHP >= 8.0 (150 اختبار PHPUnit على الإصدارات 8.0 – 8.6 في CI، إلى جانب PHPStan بمستوى 8 على `src/`)
- نظام 64 بت (مطلوب لعمليات الأعداد الصحيحة الأصلية بحجم 64 بت)
- نسخة واحدة لكل عملية/coroutine — تحتفظ نسخة Snowflake بحالة التسلسل في الذاكرة، ولا يجوز مشاركتها بين العمليات أو الـ coroutines

## التثبيت

```bash
composer require erikwang2013/snowflake-php
```

## بداية سريعة

```php
use Erikwang2013\Snowflake\Snowflake;

$snowflake = new Snowflake();
$id = $snowflake->id();          // e.g. 508047278033704960
$id = $snowflake->nextId();      // alias for id()
```

مع تحديد worker وdatacenter مخصّصين:

```php
$snowflake = new Snowflake(workerId: 5, datacenterId: 3);
$id = $snowflake->id();
```

## مرجع الإعدادات

| المفتاح | النوع | الافتراضي | الوصف |
|-----|------|---------|-------------|
| `epoch` | int | `1704067200000` | epoch مخصّص بالمللي ثانية (الافتراضي: 2024-01-01 UTC) |
| `worker_id` | int | `0` | معرّف الـ worker/العقدة |
| `datacenter_id` | int | `0` | معرّف الـ datacenter |
| `worker_bits` | int | `5` | عدد بتات معرّف الـ worker |
| `datacenter_bits` | int | `5` | عدد بتات معرّف الـ datacenter |
| `sequence_bits` | int | `12` | عدد بتات الرقم التسلسلي |
| `sequence_resolver` | string | `SequentialSequenceResolver` | الاسم الكامل (FQCN) لـ SequenceResolver |
| `clock_tolerance_ms` | int | `0` | أقصى انحراف للساعة إلى الخلف (0 = صارم) |
| `clock_drift_strategy` | string | `'throw'` | يرفض `'throw'` التوليد عندما تتراجع الساعة إلى الخلف بما يتجاوز حدّ التسامح؛ أما `'wait'` فينتظر حتى تلحق ساعة النظام، ثم يستسلم بعد `clock_drift_wait_ms` ويُطلق `ClockDriftException` |
| `clock_drift_wait_ms` | int | `1000` | مدة انتظار استراتيجية `'wait'` قبل الاستسلام |

### توزيع البتات

التوزيع الافتراضي (63 بتًا للبيانات + 1 بت للإشارة = 64 بتًا إجمالًا):

```
| reserved(1) |  timestamp(41)   | datacenter(5) | worker(5) | sequence(12) |
```

أقصى عمر مع الـ epoch الافتراضي: نحو 69 سنة (حتى عام 2093 تقريبًا).

كل بت يُمنح لمعرّف العقدة أو للتسلسل يُقتطع من الطابع الزمني، لذا فإن تسلسلًا عريضًا يقصّر عمر المولّد بصمت:

| بتات worker + datacenter + sequence | بتات الطابع الزمني | العمر المتاح |
|---|---|---|
| 5 + 5 + 12 (الافتراضي) | 41 | نحو 69.7 سنة |
| 7 + 7 + 10 | 39 | نحو 17.4 سنة |
| 5 + 5 + 16 | 37 | نحو 4.4 سنة |
| 5 + 5 + 20 | 33 | نحو 99 يومًا |

اطلب حدّ أي توزيع:

```php
Snowflake::lifespanMs();                                                     // default layout, ~69.7 years in ms
Snowflake::lifespanMs(workerBits: 7, datacenterBits: 7, sequenceBits: 10);   // ~17.4 years in ms
```

`Snowflake::lifespanMs(int $workerBits = 5, int $datacenterBits = 5, int $sequenceBits = 12): int` يعيد أقصى إزاحة زمنية بالمللي ثانية لتوزيع معيّن؛ والقيم الافتراضية للوسائط هي التوزيع الافتراضي. وبمجرد بلوغ الإزاحة هذا الحدّ يكون الـ epoch قد استُنفد — وأي epoch قديم انتهت نافذته يجعل أول استدعاء لـ `id()` يُطلق `TimestampOverflowException`.

### استخدام مصفوفة الإعدادات

```php
$snowflake = Snowflake::fromConfig([
    'worker_id' => 1,
    'datacenter_id' => 2,
    'epoch' => 1704067200000,
]);
$id = $snowflake->id();
```

## التكامل مع أطر العمل

### Laravel

تدعم الحزمة الاكتشاف التلقائي (auto-discovery) في Laravel. بعد التثبيت:

1. انشر ملف الإعدادات (اختياري):
```bash
php artisan vendor:publish --tag=snowflake-config
```

2. اضبط متغيرات البيئة في `.env`:
```env
SNOWFLAKE_WORKER_ID=1
SNOWFLAKE_DATACENTER_ID=1
```

3. استخدم الـ Facade أو حقن الاعتماديات:
```php
// Facade
use Snowflake;
$id = Snowflake::id();

// Dependency injection
use Erikwang2013\Snowflake\Snowflake;

class OrderController
{
    public function store(Snowflake $snowflake)
    {
        $orderId = $snowflake->id();
    }
}

// Container access
$id = app('snowflake')->id();
$id = app(Snowflake::class)->id();
```

### Webman

1. انسخ إعدادات الإضافة إلى مشروعك:
```bash
cp vendor/erikwang2013/snowflake-php/src/Adapters/Webman/config/app.php \
   config/plugin/erikwang2013/snowflake-php/app.php
```

2. سجّل نسخة وحيدة (singleton) في `process.php` أو في التمهيد (bootstrap):
```php
use Erikwang2013\Snowflake\Snowflake;

Worker::$container->add(Snowflake::class, function () {
    return Snowflake::fromConfig(
        config('plugin.erikwang2013.snowflake-php.app.snowflake')
    );
});
```

3. الاستخدام:
```php
$id = Worker::$container->get(Snowflake::class)->id();
```

### ThinkPHP 6+

1. انسخ ملف الإعدادات إلى مشروعك:
```bash
cp vendor/erikwang2013/snowflake-php/src/Adapters/ThinkPHP/config/snowflake.php \
   config/snowflake.php
```

2. سجّل الخدمة في `app/service.php`:
```php
return [
    \Erikwang2013\Snowflake\Adapters\ThinkPHP\Service::class,
];
```

3. الاستخدام:
```php
// Container
$id = app('snowflake')->id();

// Dependency injection
use Erikwang2013\Snowflake\Snowflake;

class IndexController
{
    public function index(Snowflake $snowflake)
    {
        $id = $snowflake->id();
    }
}

// Facade
use Erikwang2013\Snowflake\Adapters\ThinkPHP\Facade;
$id = Facade::id();
```

> تم التحقق على ThinkPHP 8: الأمر `php think service:discover` ينتهي بالرمز 0، و`app('snowflake')` وحقن `Snowflake` والـ Facade كلها تحصل على نفس نسخة المولّد المشتركة.

### Hyperf

1. انشر ملف الإعدادات:
```bash
php bin/hyperf.php vendor:publish erikwang2013/snowflake-php
```

2. سجّل ربط الـ DI في `config/autoload/dependencies.php`:
```php
use Erikwang2013\Snowflake\Snowflake;

return [
    Snowflake::class => function () {
        return Snowflake::fromConfig(config('snowflake'));
    },
];
```

3. الاستخدام عبر حقن المُنشئ (constructor injection):
```php
use Erikwang2013\Snowflake\Snowflake;

class OrderService
{
    public function __construct(private Snowflake $snowflake) {}

    public function create(): int
    {
        return $this->snowflake->id();
    }
}
```

### Yii2

1. انسخ ملف الإعدادات إلى تطبيقك:
```bash
cp vendor/erikwang2013/snowflake-php/src/Adapters/Yii2/config/snowflake.php \
   config/snowflake.php
```

2. سجّل المولّد كنسخة وحيدة (singleton) داخل الـ container في `config/web.php` (و`config/console.php` عندما يولّد الـ console معرّفات أيضًا):
```php
use Erikwang2013\Snowflake\Adapters\Psr11\SnowflakeFactory;
use Erikwang2013\Snowflake\Snowflake;

return [
    'container' => [
        'singletons' => [
            Snowflake::class => new SnowflakeFactory(require __DIR__ . '/snowflake.php'),
        ],
    ],
];
```

3. الاستخدام:
```php
// Container
$id = Yii::$container->get(Snowflake::class)->id();

// Dependency injection — the container resolves the type hint
use Erikwang2013\Snowflake\Snowflake;

class OrderService
{
    public function __construct(private Snowflake $snowflake) {}

    public function create(): int
    {
        return $this->snowflake->id();
    }
}

$service = Yii::$container->get(OrderService::class);
```

يقرأ ملف الإعدادات المنسوخ المتغيرات نفسها `SNOWFLAKE_*` التي تستخدمها بقية المحوّلات. ويحتاج قسم `container` في الإعدادات إلى Yii 2.0.11+.

### Yii3

يهيّئ Yii3 نفسه تلقائيًا: يعلن `composer.json` عن إعدادات الحزمة في `extra.config-plugin`، لذا تدمج إضافة `yiisoft/config` الملفين `src/Adapters/Yii3/config/params.php` و`di.php` في مجموعتَي `params` و`di` لدى التطبيق عند التثبيت. من دون خطوة تسجيل.

1. تجاوز القيم الافتراضية اختياريًا في ملف `config/common/params.php` داخل تطبيقك — فالمفاتيح التي تدرجها لها الأولوية على مفاتيح الحزمة، وأي مفتاح تتركه يعود إلى القيم الافتراضية المدمجة في المولّد:
```php
return [
    'erikwang2013/snowflake-php' => [
        'worker_id' => 1,
        'datacenter_id' => 1,
    ],
];
```

2. استخدم الـ container أو حقن المُنشئ (constructor injection):
```php
use Erikwang2013\Snowflake\Snowflake;

$id = $container->get(Snowflake::class)->id();

class OrderService
{
    public function __construct(private Snowflake $snowflake) {}

    public function create(): int
    {
        return $this->snowflake->id();
    }
}
```

يسرد `params.php` كل مفتاح متاح مع قيمته الافتراضية.

### حاويات PSR-11

Symfony وSlim وLaminas وأي container آخر: سجّل المصنع (factory). فهو لا يعتمد على شيء، لذا يعمل مع أي container — ولا حاجة إلى `psr/container`:

```php
use Erikwang2013\Snowflake\Adapters\Psr11\SnowflakeFactory;

$container->set(\Erikwang2013\Snowflake\Snowflake::class, new SnowflakeFactory($config));
// or build the config from the environment:
$container->set(\Erikwang2013\Snowflake\Snowflake::class, SnowflakeFactory::fromEnvironment());
```

يقرأ `SnowflakeFactory::fromEnvironment()` المتغيرات نفسها `SNOWFLAKE_*` التي يستخدمها محوّل Laravel. ولأن حاوية PSR-11 تستدعي كائن المصنع نفسه، يصبح تعريف خدمة في Symfony سطرًا واحدًا:

```yaml
services:
  Erikwang2013\Snowflake\Snowflake:
    factory: ['@Erikwang2013\Snowflake\Adapters\Psr11\SnowflakeFactory', '__invoke']
```

## PHP خالص (بدون إطار عمل)

لا يحتاج أي شيء في هذه الحزمة إلى إطار عمل — فالمحوّلات أعلاه تكتفي بربط `Snowflake` في container نيابةً عنك. وبدون إطار عمل، أنشئه بنفسك:

```php
require __DIR__ . '/vendor/autoload.php';

use Erikwang2013\Snowflake\Snowflake;

// Same variable names the Laravel adapter uses, so one .env-style setup
// works whether or not a framework is present.
$snowflake = Snowflake::fromConfig([
    'worker_id'          => (int) (getenv('SNOWFLAKE_WORKER_ID') ?: 0),
    'datacenter_id'      => (int) (getenv('SNOWFLAKE_DATACENTER_ID') ?: 0),
    'clock_tolerance_ms' => 5,
]);

$id = $snowflake->id();
```

توجد نسخة قابلة للتشغيل من هذا — بما في ذلك singleton كسول بلا إطار عمل والثوابت (invariants) التي يتحقق منها — في [`docs/examples/plain-php.php`](../../examples/plain-php.php):

```bash
php docs/examples/plain-php.php
```

### اختيار العمر

تحتفظ النسخة بـ `lastTimestamp` ومؤشّر التسلسل في الذاكرة، لذا فمدة حياتها هي الشيء الوحيد الذي يجدر إتقانه:

| بيئة التشغيل | أنشئ النسخة |
|---------|--------------------|
| PHP-FPM وmod_php وCLI | داخل الطلب مباشرة، لكل طلب أو أمر — فلا شيء يُشارك بينها. |
| Swoole وReactPHP وRoadRunner وFrankenPHP | مرة واحدة لكل **عملية worker**، من callback بدء الـ worker، بزوج فريد `(datacenter_id, worker_id)`. |

لا تشارك نسخة واحدة بين الـ coroutines أو الخيوط: فـ `id()` يقرأ حالته ويكتبها، لذا قد يتداخل استدعاءان متزامنان فيمنحا رقم التسلسل نفسه. أنشئ نسخة لكل coroutine، أو احمِ النسخة المشتركة بقفل (mutex).

## تحليل الـ ID

فكّك ID من Snowflake إلى مكوّناته:

```php
$id = $snowflake->id();

// Using the instance (respects custom bit layout)
$parsed = $snowflake->parseId($id);
// [
//     'timestamp_ms' => 1736380800123,
//     'datetime'     => '2025-01-09 00:00:00.123',
//     'worker_id'    => 5,
//     'datacenter_id' => 3,
//     'sequence'     => 42,
// ]

// Static method (uses default bit layout)
$parsed = Snowflake::parse($id, $epoch);
```

عضو `datetime` يُنسَّق بدالة `date()` في PHP وفق **المنطقة الزمنية الافتراضية للخادم**، لذا يعرض خادمان في منطقتين زمنيتين مختلفتين المعرّف نفسه بصورة مختلفة. أما `timestamp_ms` فهي القيمة المطلقة المستقلة عن المنطقة الزمنية — قارن بها عند مطابقة المعرّفات بين الأجهزة.

## محلّلات التسلسل

ثلاثة تنفيذات مدمجة:

### SequentialSequenceResolver (الافتراضي)

سلوك Snowflake الكلاسيكي. يبدأ التسلسل من 0 في كل ميلي ثانية ويزيد بالتتابع. يضمن تصاعد المعرّفات بشكل رتيب (monotonic) داخل العقدة الواحدة.

```php
use Erikwang2013\Snowflake\Resolvers\SequentialSequenceResolver;

$snowflake = new Snowflake(
    sequenceResolver: new SequentialSequenceResolver()
);
```

### RandomSequenceResolver

يبدأ كل ميلي ثانية من رقم تسلسلي عشوائي ثم يزيد. أقل قابلية للتنبؤ من التسلسل المتتابع، مع الحفاظ على تصاعد المعرّفات داخل الميلي ثانية نفسها.

```php
use Erikwang2013\Snowflake\Resolvers\RandomSequenceResolver;

$snowflake = new Snowflake(
    sequenceResolver: new RandomSequenceResolver()
);
```

### محلّل مخصّص

نفّذ واجهة `Erikwang2013\Snowflake\Contracts\SequenceResolver`:

```php
use Erikwang2013\Snowflake\Contracts\SequenceResolver;

class SharedCounterSequenceResolver implements SequenceResolver
{
    public function next(int $timestamp, int $maxSequence): ?int
    {
        $key = "snowflake:seq:{$timestamp}";
        $seq = redis()->incr($key);
        redis()->expire($key, 1);

        if ($seq > $maxSequence) {
            return null;
        }

        return $seq - 1;
    }
}
```

### RedisSequenceResolver

تحتفظ المحلّلات داخل العملية بالتسلسل في الذاكرة، لذا قد تمنح عمليات تتشارك معرّف العقدة نفسه رقم التسلسل ذاته. أما `RedisSequenceResolver` فيحتفظ بالعدّاد في Redis بدلًا من ذلك — وهو الخيار المناسب عندما تتشارك عدة عمليات زوج `(datacenter_id, worker_id)` واحدًا:

```php
use Erikwang2013\Snowflake\Resolvers\RedisSequenceResolver;

// Any client exposing incr(string $key): int and expire(string $key, int $seconds): bool
$resolver = new RedisSequenceResolver($redis, 'snowflake:seq:', 1);
$snowflake = new Snowflake(sequenceResolver: $resolver);
```

`__construct(object $client, string $keyPrefix = 'snowflake:seq:', int $ttlSeconds = 1)` — يُحقن العميل (client) من الخارج، فلا حاجة إلى إضافة `redis` ولا إلى Predis. ومدة TTL الطويلة آمنة: إذ يستمر العدّاد عندئذ في النمو داخل الميلي ثانية نفسها، وهو ما يعيد `null` بشكل صحيح حتى تبدأ الميلي ثانية التالية.

## معالجة الاستثناءات

| الاستثناء | متى يُرمى |
|-----------|------|
| `InvalidWorkerIdException` | معرّف الـ worker يتجاوز `2^worker_bits - 1` |
| `InvalidDatacenterIdException` | معرّف الـ datacenter يتجاوز `2^datacenter_bits - 1` |
| `ClockDriftException` | تراجعت ساعة النظام إلى الخلف بما يتجاوز حدّ التسامح |
| `TimestampOverflowException` | استُنفد الـ epoch (انتهى عمر التوليد) |
| `SnowflakeException` | الاستثناء الأساسي لجميع استثناءات الحزمة |

## النشر الموزّع

عند التشغيل عبر عدة خوادم أو عمليات، تأكد من أن كل نسخة تستخدم زوجًا فريدًا `(datacenter_id, worker_id)`:

```php
// Read from environment, hostname hash, or service discovery
$workerId = (int) getenv('WORKER_ID');
$datacenterId = (int) getenv('DC_ID');

$snowflake = new Snowflake(
    workerId: $workerId,
    datacenterId: $datacenterId
);
```

مع التوزيع الافتراضي 5+5 بت، يمكنك دعم حتى 32 مركز بيانات × 32 worker = 1024 عقدة فريدة.

لدعم عدد أكبر من الـ workers، عدّل توزيع البتات:

```php
// 10 worker bits = 1024 workers, 1 datacenter bit = 2 datacenters
$snowflake = new Snowflake(
    workerId: $workerId,
    workerBits: 10,
    datacenterBits: 1
);
```

## الأداء

تولّد المعرّفات بالكامل داخل العملية دون أي اعتماديات خارجية، لذا تحدّ الإنتاجيةَ سرعةُ استدعاء `microtime()` في PHP نفسه بالإضافة إلى بضعة عمليات على الأعداد الصحيحة.

قِيست على نواة واحدة من جهاز مطوّر (PHP 8.3.7، **Xdebug معطّل**، 300 ألف تكرار، أفضل 5 محاولات):

| العملية | الإنتاجية | لكل استدعاء |
|-----------|-----------:|---------:|
| `microtime(true)` وحدها — الحدّ الأدنى | 10.3M/s | 97 ns |
| `id()` — التوزيع الافتراضي 5+5+12 | **1.6M/s** | 633 ns |
| `id()` + `parseId()` | 282k/s | 3.5 µs |
| `Snowflake::fromConfig()` | 167k/s | 6.0 µs |

يكلّف التوليد نحو ستة أضعاف استدعاء الساعة المجرّد، ويظل سقف تسلسل العقدة (4096 معرّفًا/ms = 4.1M/s) أعلى بكثير مما تستهلكه عملية PHP واحدة. أما التحليل والبناء فهما عمليتان تشخيصيتان لا مساران ساخنان — ابنِ النسخة مرة واحدة لكل عملية وأبقِ `parseId()` خارج الحلقات المكثّفة.

أعِد إنتاج القياس على جهازك:

```bash
php scripts/benchmark.php
```

يطبع ops/sec وns/op مقابل خط أساس من `microtime()` المجرّدة، بأفضل نتيجة من N مع المدى. وهناك أمران يحدّدان ما إذا كانت الأرقام المطلقة ذات معنى: **Xdebug** (قد يكلّف رتبة كاملة من حيث الحجم — وتصرّح الترويسة عند تحميله) ومضيف مزدحم أو افتراضي، إذ قد يطغى استدعاء ساعته هو على القياس. قارن بخط الأساس بدل قراءة أي رقم منفرد كوعد.

## نرحّب بدعمكم

| WeChat Pay | Alipay |
|:---:|:---:|
| ![WeChat Pay](../../weixinpay.png) | ![Alipay](../../alipay.png) |

> إذا أفادك هذا المشروع، فلا تتردد في إبداء دعمك~

---

## الترخيص

MIT — Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
