# Laravel CRUD Kit — أداة توليد CRUD كامل بأمر واحد

أمر واحد في Artisan بيبني لك موديول CRUD كامل: الميجريشن، الموديل، الكنترولر، الفورم ريكوست، فيوهات Blade بتايلويند وواجهة عربية RTL، والراوت.

```bash
php artisan make:crud Post title:string body:text published:boolean
```

بدل ما تكتب الميجريشن والموديل والكنترولر وأربع فيوهات بإيدك كل مرة، بتكتب سطر واحد وتطلع بصفحات شغالة تفتحها في المتصفح على طول.

![صفحة القائمة](docs/screenshots/01-index.png)

| إضافة سجل | صفحة العرض |
|---|---|
| ![فورم الإضافة](docs/screenshots/02-create.png) | ![صفحة العرض](docs/screenshots/03-show.png) |

| رسائل التحقق بالعربي | سجلات بحقول مختلفة |
|---|---|
| ![أخطاء التحقق](docs/screenshots/04-validation.png) | ![لوحة المنتجات](docs/screenshots/05-admin-products.png) |

---

## المتطلبات

- PHP 8.2 أو أحدث
- Laravel 12 أو 13
- مشروع فيه `app/Http/Controllers/Controller.php` (الافتراضي في أي مشروع لارافيل جديد)

## التثبيت

الباكدج مش على Packagist، فبتضيف الريبو الأول وبعدها تثبّتها:

```bash
composer config repositories.crud-kit vcs https://github.com/0x15b3f/laravel-crud-kit
composer require 0x15b3f/laravel-crud-kit:^1.0
```

لارافيل بيسجّل الـ Service Provider لوحده (auto-discovery)، وأمر `php artisan make:crud` هيبقى جاهز على طول من غير أي خطوة إضافية.

اختياري — لو عايز تعدّل الإعدادات أو الليّاوت:

```bash
php artisan vendor:publish --tag=crud-kit-config   # config/crud-kit.php
php artisan vendor:publish --tag=crud-kit-views    # الليّاوت والفيوهات العامة
```

## الاستخدام

```bash
# بسيط
php artisan make:crud Post title:string body:text published:boolean

# بأسماء عربية في الواجهة
php artisan make:crud Product name:string price:decimal stock:integer active:boolean \
    --label=المنتج --label-plural=المنتجات

# جوه لوحة تحكم على /admin
php artisan make:crud Category name:string --prefix=admin --label=التصنيف --label-plural=التصنيفات

# من غير حقول: هيستخدم name:string و description:text?
php artisan make:crud Note
```

وبعدها:

```bash
php artisan migrate
```

وافتح `/posts` (أو `/admin/categories` لو استخدمت `--prefix`).

### صيغة الحقول

```
name:type
name:type?          ← علامة ? في آخر النوع تخلي الحقل اختياري (nullable)
name:type:التسمية   ← التسمية العربية اللي تظهر في الفورم والجدول ورسائل الخطأ
```

مثال كامل:

```bash
php artisan make:crud Article \
    title:string:العنوان \
    'summary:text?:الملخص' \
    price:decimal \
    published_at:dateTime? \
    is_featured:boolean
```

### الأنواع المدعومة

| النوع | العمود في الميجريشن | التحقق | الإدخال في الفورم |
|---|---|---|---|
| `string` | `string` | `string, max:255` | text |
| `text` | `text` | `string, max:5000` | textarea |
| `longText` | `longText` | `string, max:20000` | textarea |
| `email` | `string` | `email, max:255` | email |
| `url` | `string` | `url, max:255` | url |
| `ip` | `string` | `ip` | text |
| `uuid` | `uuid` | `uuid` | text |
| `integer` / `bigInteger` / `smallInteger` / `tinyInteger` | نفس النوع | `integer` | number |
| `decimal` | `decimal(12,2)` | `numeric` | number, step 0.01 |
| `float` | `float` | `numeric` | number |
| `boolean` | `boolean` (default false) | `boolean` | checkbox |
| `date` | `date` | `date` | date |
| `dateTime` / `timestamp` | نفس النوع | `date` | datetime-local |
| `time` | `time` | `date_format:H:i` | time |
| `json` | `json` | `array` | textarea |

الحقل اللي من غير `?` بيبقى `required` في الفورم ومش nullable في الداتابيز، واللي فيه `?` بيبقى `nullable`.

### الخيارات

| الخيار | الوظيفة |
|---|---|
| `--label=` | الاسم العربي المفرد للكيان (مثال: المقالة) |
| `--label-plural=` | الجمع (مثال: المقالات) |
| `--prefix=` | بادئة للراوت والفيوهات (مثال: `admin` → `/admin/posts`، `resources/views/admin/posts`، وأسماء راوتس `admin.posts.*`) |
| `--force` | استبدال الملفات الموجودة |
| `--no-route` | من غير إضافة الراوت في `routes/web.php` |

## الملفات اللي بتتولد

لموديل `Post` بحقول `title, body, published`:

```
database/migrations/2026_12_25_224531_create_posts_table.php
app/Models/Post.php
app/Http/Requests/PostRequest.php
app/Http/Controllers/PostController.php
resources/views/posts/index.blade.php
resources/views/posts/create.blade.php
resources/views/posts/edit.blade.php
resources/views/posts/show.blade.php
resources/views/posts/_form.blade.php
routes/web.php                    ← سطر الراوت
```

لو الملف موجود، الأمر بيتخطاه ويقول لك؛ ومش بيلمس أي ملف موجود إلا مع `--force`، واللي بيعيد كتابة نفس الميجريشن بدل ما يعمل نسخة مكررة.

الكنترولر اللي بيتولد فيه:

- `index` ببحث على الحقول النصية وترقيم صفحات مع الحفاظ على الـ query string
- `create` / `store` بتحقق ورسالة نجاح
- `show` / `edit` / `update` / `destroy`
- رسائل خطأ عربية وأسماء حقول عربية متولدة من التسميات

## التخصيص

في `config/crud-kit.php`:

- `model_namespace` / `controller_namespace` / `request_namespace`
- `migrations_path` / `views_path` / `route_file`
- `prefix` — البادئة الافتراضية
- `layout` — الليّاوت اللي الصفحات بتمتد منه (الافتراضي ليّاوت الباكدج `crud-kit::layout`)
- `ui.app_name` / `ui.per_page`
- `labels` — قاموس أسماء الحقول الشائعة بالعربي

### الستايل

ليّاوت الباكدج بيستخدم Tailwind من CDN عشان الصفحات تشتغل من غير build. لو المشروع فيه `public/build/manifest.json` (يعني عملت `npm run build`)، بيستخدم `@vite('resources/css/app.css')` تلقائيًا. وتقدر تحوّل الصفحات لليّاوت بتاعك من `layout`.

## اللي ناقص

- مفيش علاقات (foreign keys / `belongsTo` / `hasMany`) — تتضاف بإيدك.
- مفيش رفع ملفات أو صور في النسخة دي.
- الراوتس اللي بتتولد من غير auth middleware؛ لو محتاجها ورا تسجيل الدخول ضيف `middleware('auth')`.
- البحث على الحقول النصية بس (`string, text, longText, email, url`).
- اسم الموديل من مقطع واحد (`Post` أو `BlogPost`)؛ مش بيدعم `Admin/Post`.

---

# English

One Artisan command that scaffolds a complete CRUD module: migration, Eloquent model, resource controller, form request, Blade views (Tailwind, Arabic RTL) and the resource route.

```bash
php artisan make:crud Post title:string body:text published:boolean
```

## Requirements

- PHP 8.2+
- Laravel 12 or 13
- A standard app with `app/Http/Controllers/Controller.php` (the default in any new Laravel app)

## Installation

The package is not on Packagist yet, so point Composer at the repository first:

```bash
composer config repositories.crud-kit vcs https://github.com/0x15b3f/laravel-crud-kit
composer require 0x15b3f/laravel-crud-kit:^1.0
```

Laravel's package auto-discovery registers `CrudKit\CrudKitServiceProvider`, so `php artisan make:crud` is available immediately.

Optional:

```bash
php artisan vendor:publish --tag=crud-kit-config   # config/crud-kit.php
php artisan vendor:publish --tag=crud-kit-views    # the RTL layout and package views
```

Installing from a local checkout instead:

```bash
composer config repositories.crud-kit path /path/to/laravel-crud-kit
composer require 0x15b3f/laravel-crud-kit:@dev
```

## Usage

```bash
# Basic
php artisan make:crud Post title:string body:text published:boolean

# Arabic labels in the UI
php artisan make:crud Product name:string price:decimal stock:integer active:boolean \
    --label=المنتج --label-plural=المنتجات

# Inside an admin panel under /admin
php artisan make:crud Category name:string --prefix=admin --label=التصنيف --label-plural=التصنيفات

# No fields at all: falls back to name:string and description:text?
php artisan make:crud Note
```

Then:

```bash
php artisan migrate
```

Open `/posts` (or `/admin/categories` when using `--prefix`).

### Field syntax

```
name:type
name:type?          → the trailing ? makes the field optional (nullable)
name:type:Label     → Arabic label used in the form, table and messages
```

Full example:

```bash
php artisan make:crud Article \
    title:string:العنوان \
    'summary:text?:الملخص' \
    price:decimal \
    published_at:dateTime? \
    is_featured:boolean
```

### Supported types

| Type | Migration column | Validation | Form input |
|---|---|---|---|
| `string` | `string` | `string, max:255` | text |
| `text` | `text` | `string, max:5000` | textarea |
| `longText` | `longText` | `string, max:20000` | textarea |
| `email` | `string` | `email, max:255` | email |
| `url` | `string` | `url, max:255` | url |
| `ip` | `string` | `ip` | text |
| `uuid` | `uuid` | `uuid` | text |
| `integer`, `bigInteger`, `smallInteger`, `tinyInteger` | matching column | `integer` | number |
| `decimal` | `decimal(12,2)` | `numeric` | number, step 0.01 |
| `float` | `float` | `numeric` | number |
| `boolean` | `boolean`, default false | `boolean` | checkbox |
| `date` | `date` | `date` | date |
| `dateTime`, `timestamp` | matching column | `date` | datetime-local |
| `time` | `time` | `date_format:H:i` | time |
| `json` | `json` | `array` | textarea |

Fields without `?` are `required` in the form and not nullable in the database. Fields with `?` are `nullable`.

### Options

| Option | Purpose |
|---|---|
| `--label=` | Arabic singular label for the entity (e.g. المقالة) |
| `--label-plural=` | Arabic plural label (e.g. المقالات) |
| `--prefix=` | Route and view prefix (e.g. `admin` → `/admin/posts`, `resources/views/admin/posts`, route names `admin.posts.*`) |
| `--force` | Overwrite files that already exist |
| `--no-route` | Skip appending the route to `routes/web.php` |

## Generated files

For `Post` with `title`, `body`, `published`:

```
database/migrations/2026_12_25_224531_create_posts_table.php
app/Models/Post.php
app/Http/Requests/PostRequest.php
app/Http/Controllers/PostController.php
resources/views/posts/index.blade.php
resources/views/posts/create.blade.php
resources/views/posts/edit.blade.php
resources/views/posts/show.blade.php
resources/views/posts/_form.blade.php
routes/web.php                    ← the resource route
```

If a file already exists the command skips it and tells you; it never overwrites existing files unless you pass `--force`. With `--force` it rewrites the existing migration instead of creating a duplicate.

## Customization

`config/crud-kit.php` exposes `model_namespace`, `controller_namespace`, `request_namespace`, `migrations_path`, `views_path`, `route_file`, `prefix`, `layout`, `ui.app_name`, `ui.per_page` and a `labels` dictionary of Arabic field names.

### Styling

The package layout uses the Tailwind CDN so the generated pages work with no build step. If the app has `public/build/manifest.json`, the layout uses `@vite('resources/css/app.css')` instead. You can also point `layout` at your own layout.

## Limitations

- No relationships (foreign keys, `belongsTo` / `hasMany`) — add them by hand.
- No file or image uploads in this version.
- Generated routes have no auth middleware; wrap them (`middleware('auth')`) if needed.
- Search runs on text columns only (`string`, `text`, `longText`, `email`, `url`).
- Single-segment model names (`Post`, `BlogPost`); nested namespaces are not supported.

## Tested

Verified against fresh Laravel 12.78 and Laravel 13.49 apps: Composer install, generation for several models (with `--prefix`, Arabic labels, decimals, dates, booleans), `migrate`, then create / show / edit / update / delete / search / validation in a real browser with no console errors.

## License

MIT
