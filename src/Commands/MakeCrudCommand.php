<?php

namespace CrudKit\Commands;

use CrudKit\Support\Field;
use CrudKit\Support\FieldParser;
use CrudKit\Support\ModelInfo;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use InvalidArgumentException;

class MakeCrudCommand extends Command
{
    protected $signature = 'make:crud
                            {name : اسم الموديل بالإنجليزية، مثل Post}
                            {fields?* : الحقول بالشكل name:type — مثال: title:string body:text published:boolean. ضيف ? بعد النوع لو الحقل اختياري، والاسم العربي كجزء ثالث}
                            {--force : استبدال الملفات اللي موجودة بالفعل}
                            {--no-route : من غير إضافة الراوت في routes/web.php}
                            {--prefix= : بادئة للراوت والفيوهات، مثل admin}
                            {--label= : اسم عربي للموديل في الواجهة}
                            {--label-plural= : جمع الاسم العربي}';

    protected $description = 'أمر واحد يبني CRUD كامل: ميجريشن، موديل، كنترولر، فورم ريكوست، فيوهات Blade بالعربي وراوت';

    /** @var array<int, string> */
    private array $created = [];

    /** @var array<int, string> */
    private array $skipped = [];

    public function __construct(private readonly Filesystem $files)
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $name = trim((string) $this->argument('name'));

        if (! preg_match('/^[A-Za-z][A-Za-z0-9_]*$/', $name)) {
            $this->error('اسم الموديل لازم يبدأ بحرف إنجليزي ويكون من غير مسافات (مثال: Post أو BlogPost).');

            return self::FAILURE;
        }

        $prefix = (string) ($this->option('prefix') ?: config('crud-kit.prefix', ''));

        $info = ModelInfo::from(
            $name,
            $prefix,
            $this->option('label') ? (string) $this->option('label') : null,
            $this->option('label-plural') ? (string) $this->option('label-plural') : null,
        );

        try {
            $fields = $this->fields();
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $this->writeMigration($info, $fields);
        $this->writeModel($info, $fields);
        $this->writeRequest($info, $fields);
        $this->writeController($info, $fields);
        $this->writeViews($info, $fields);

        if (! $this->option('no-route')) {
            $this->writeRoute($info);
        }

        $this->summary($info);

        return self::SUCCESS;
    }

    /**
     * @return array<int, Field>
     */
    private function fields(): array
    {
        $raw = array_values(array_filter((array) $this->argument('fields'), fn ($value) => trim((string) $value) !== ''));

        if ($raw === []) {
            $this->warn('مفيش حقول متحددة، هنستخدم الافتراضي: name:string و description:text?');
            $raw = ['name:string', 'description:text?'];
        }

        return FieldParser::parse($raw);
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function writeMigration(ModelInfo $info, array $fields): void
    {
        $directory = base_path((string) config('crud-kit.migrations_path', 'database/migrations'));
        $existing = $this->files->glob($directory.'/*_'.$info->migrationName().'.php');

        if ($existing !== []) {
            if (! $this->option('force')) {
                $this->skipped[] = str_replace(base_path().'/', '', $existing[0]);

                return;
            }

            // مع --force بنكتب فوق نفس الملف بدل ما نعمل ميجريشن تاني مكرر.
            $path = str_replace(base_path().'/', '', $existing[0]);
        } else {
            $path = str_replace(base_path().'/', '', $directory).'/'.now()->format('Y_m_d_His').'_'.$info->migrationName().'.php';
        }

        $columns = implode("\n", array_map(fn (Field $field) => $field->migrationLine(), $fields));

        $content = $this->stub('migration.stub', [
            'migrationColumns' => $columns,
        ]);

        $this->writeFile($path, $content, $info);
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function writeModel(ModelInfo $info, array $fields): void
    {
        $casts = $this->renderCasts($fields);

        $content = $this->stub('model.stub', [
            'fillable' => implode("\n", array_map(fn (Field $field) => "        '{$field->name}',", $fields)),
            'castsMethod' => $casts,
        ]);

        $this->writeFile(
            $this->appPath((string) config('crud-kit.model_namespace', 'App\\Models'), $info->model),
            $content,
            $info,
        );
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function writeRequest(ModelInfo $info, array $fields): void
    {
        $content = $this->stub('request.stub', [
            'rules' => $this->renderRules($fields),
            'attributes' => $this->renderAttributes($fields),
            'messages' => $this->renderMessages($fields),
        ]);

        $this->writeFile(
            $this->appPath((string) config('crud-kit.request_namespace', 'App\\Http\\Requests'), $info->request()),
            $content,
            $info,
        );
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function writeController(ModelInfo $info, array $fields): void
    {
        $content = $this->stub('controller.stub', [
            'searchBlock' => $this->renderSearchBlock($fields),
            'perPage' => (string) config('crud-kit.ui.per_page', 10),
        ]);

        $this->writeFile(
            $this->appPath((string) config('crud-kit.controller_namespace', 'App\\Http\\Controllers'), $info->controller()),
            $content,
            $info,
        );
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function writeViews(ModelInfo $info, array $fields): void
    {
        $directory = $info->viewDirectory();

        $shared = [
            'searchForm' => $this->renderSearchForm($fields),
            'tableHeaders' => $this->renderTableHeaders($fields),
            'tableCells' => $this->renderTableCells($info, $fields),
            'formFields' => $this->renderFormFields($info, $fields),
            'showRows' => $this->renderShowRows($info, $fields),
            'columnCount' => (string) (count($fields) + 2),
        ];

        foreach (['index', 'create', 'edit', 'show', '_form'] as $view) {
            $this->writeFile(
                $directory.'/'.$view.'.blade.php',
                $this->stub('views/'.$view.'.stub', $shared),
                $info,
            );
        }
    }

    private function writeRoute(ModelInfo $info): void
    {
        $path = base_path((string) config('crud-kit.route_file', 'routes/web.php'));

        if (! $this->files->exists($path)) {
            $this->files->ensureDirectoryExists(dirname($path));
            $this->files->put($path, "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n");
        }

        $routes = $this->files->get($path);

        if (str_contains($routes, "Route::resource('{$info->routeUri()}'")) {
            $this->skipped[] = str_replace(base_path().'/', '', $path).' (الراوت موجود بالفعل)';

            return;
        }

        $controller = trim((string) config('crud-kit.controller_namespace', 'App\\Http\\Controllers'), '\\').'\\'.$info->controller();

        $names = $info->prefix !== '' ? "->names('{$info->routeName()}')" : '';

        $block = "\n// CRUD Kit: {$info->routeUri()}\n"
            ."Route::resource('{$info->routeUri()}', \\{$controller}::class){$names};\n";

        $this->files->append($path, $block);
        $this->created[] = str_replace(base_path().'/', '', $path);
    }

    /**
     * مسار كلاس داخل مجلد app من الـ namespace.
     */
    private function appPath(string $namespace, string $class): string
    {
        $namespace = trim($namespace, '\\');

        if ($namespace === 'App') {
            $namespace = '';
        } elseif (str_starts_with($namespace, 'App\\')) {
            $namespace = substr($namespace, 4);
        }

        $directory = str_replace('\\', '/', $namespace);

        return 'app/'.($directory !== '' ? $directory.'/' : '').$class.'.php';
    }

    private function writeFile(string $relativePath, string $contents, ModelInfo $info): void
    {
        $path = base_path($relativePath);

        if ($this->files->exists($path) && ! $this->option('force')) {
            $this->skipped[] = $relativePath;

            return;
        }

        $this->files->ensureDirectoryExists(dirname($path));
        $this->files->put($path, $this->replaceTokens($contents, $info));

        $this->created[] = $relativePath;
    }

    /**
     * @param  array<string, string>  $extra
     */
    private function stub(string $name, array $extra = []): string
    {
        $content = $this->files->get(__DIR__.'/../../stubs/'.$name);

        foreach ($extra as $key => $value) {
            $content = str_replace('[[['.$key.']]]', $value, $content);
        }

        return $content;
    }

    private function replaceTokens(string $content, ModelInfo $info): string
    {
        $replacements = [
            '[[modelNamespace]]' => trim((string) config('crud-kit.model_namespace', 'App\\Models'), '\\'),
            '[[controllerNamespace]]' => trim((string) config('crud-kit.controller_namespace', 'App\\Http\\Controllers'), '\\'),
            '[[requestNamespace]]' => trim((string) config('crud-kit.request_namespace', 'App\\Http\\Requests'), '\\'),
            '[[model]]' => $info->model,
            '[[modelPlural]]' => $info->plural(),
            '[[modelVariable]]' => $info->variable(),
            '[[modelVariables]]' => $info->variables(),
            '[[table]]' => $info->table(),
            '[[routeName]]' => $info->routeName(),
            '[[viewPath]]' => $info->viewPath(),
            '[[controller]]' => $info->controller(),
            '[[request]]' => $info->request(),
            '[[layout]]' => (string) config('crud-kit.layout', 'crud-kit::layout'),
            '[[singularLabel]]' => $info->singularLabel(),
            '[[pluralLabel]]' => $info->pluralLabel(),
        ];

        return str_replace(array_keys($replacements), array_values($replacements), $content);
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderCasts(array $fields): string
    {
        $lines = [];

        foreach ($fields as $field) {
            $cast = $field->cast();

            if ($cast !== null) {
                $lines[] = "            '{$field->name}' => '{$cast}',";
            }
        }

        if ($lines === []) {
            return '';
        }

        return "\n\n    /**\n     * @return array<string, string>\n     */\n    protected function casts(): array\n    {\n        return [\n"
            .implode("\n", $lines)
            ."\n        ];\n    }";
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderRules(array $fields): string
    {
        $lines = [];

        foreach ($fields as $field) {
            $rules = implode(', ', array_map(fn (string $rule) => "'".$rule."'", $field->rules()));
            $lines[] = "            '{$field->name}' => [{$rules}],";
        }

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderAttributes(array $fields): string
    {
        return implode("\n", array_map(
            fn (Field $field) => "            '{$field->name}' => '".str_replace("'", "\\'", $field->label())."',",
            $fields,
        ));
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderMessages(array $fields): string
    {
        $dictionary = [
            'required' => 'حقل :attribute مطلوب.',
            'string' => 'حقل :attribute لازم يكون نص.',
            'integer' => 'حقل :attribute لازم يكون رقم صحيح.',
            'numeric' => 'حقل :attribute لازم يكون رقم.',
            'boolean' => 'حقل :attribute لازم يكون نعم أو لا.',
            'date' => 'حقل :attribute لازم يكون تاريخ صحيح.',
            'date_format' => 'حقل :attribute لازم يكون بصيغة ساعة:دقيقة.',
            'email' => 'حقل :attribute لازم يكون بريد إلكتروني صحيح.',
            'url' => 'حقل :attribute لازم يكون رابط صحيح.',
            'ip' => 'حقل :attribute لازم يكون عنوان IP صحيح.',
            'uuid' => 'حقل :attribute لازم يكون UUID صحيح.',
            'array' => 'حقل :attribute لازم يكون مصفوفة.',
            'max' => 'حقل :attribute أطول من المسموح (:max).',
            'min' => 'حقل :attribute أقصر من المسموح (:min).',
        ];

        $used = [];

        foreach ($fields as $field) {
            foreach ($field->rules() as $rule) {
                $base = explode(':', $rule)[0];

                if (isset($dictionary[$base])) {
                    $used[$base] = $dictionary[$base];
                }
            }
        }

        $ordered = array_intersect_key($dictionary, $used);

        return implode("\n", array_map(
            fn (string $key, string $message) => "            '{$key}' => '{$message}',",
            array_keys($ordered),
            array_values($ordered),
        ));
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderSearchBlock(array $fields): string
    {
        $searchable = array_values(array_filter($fields, fn (Field $field) => $field->isSearchable()));

        if ($searchable === []) {
            return '';
        }

        $lines = [];
        $lines[] = '            ->when($search !== \'\', function ($query) use ($search) {';
        $lines[] = '                $query->where(function ($query) use ($search) {';

        foreach ($searchable as $index => $field) {
            $method = $index === 0 ? 'where' : 'orWhere';
            $lines[] = "                    \$query->{$method}('{$field->name}', 'like', \"%{\$search}%\");";
        }

        $lines[] = '                });';
        $lines[] = '            })';

        return implode("\n", $lines);
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderSearchForm(array $fields): string
    {
        $searchable = array_filter($fields, fn (Field $field) => $field->isSearchable());

        if ($searchable === []) {
            return '';
        }

        return <<<'BLADE'
    <form method="GET" action="{{ route('[[routeName]].index') }}" class="mt-6 flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 bg-white p-3 shadow-sm">
        <input type="search" name="q" value="{{ $search }}" placeholder="ابحث في السجلات..."
               class="min-w-0 flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200">
        <button type="submit" class="rounded-lg bg-slate-900 px-5 py-2 text-sm font-bold text-white transition hover:bg-slate-700">بحث</button>
        @if ($search !== '')
            <a href="{{ route('[[routeName]].index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">مسح</a>
        @endif
    </form>
BLADE;
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderTableHeaders(array $fields): string
    {
        return implode("\n", array_map(
            fn (Field $field) => "            <th class=\"px-4 py-3\">".e($field->label())."</th>",
            $fields,
        ));
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderTableCells(ModelInfo $info, array $fields): string
    {
        $variable = '$'.$info->variable();
        $cells = [];

        foreach ($fields as $field) {
            $value = $variable.'->'.$field->name;

            $content = match (true) {
                $field->isBoolean() => "@if({$value})\n"
                    ."                  <span class=\"inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700\">نعم</span>\n"
                    ."                @else\n"
                    ."                  <span class=\"inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-500\">لا</span>\n"
                    ."                @endif",
                $field->type === 'date' => "{{ {$value}?->format('Y-m-d') ?? '—' }}",
                in_array($field->type, ['dateTime', 'timestamp'], true) => "<span dir=\"ltr\" class=\"inline-block\">{{ {$value}?->format('Y-m-d H:i') ?? '—' }}</span>",
                $field->type === 'time' => "{{ {$value}?->format('H:i') ?? '—' }}",
                $field->type === 'decimal' => "{{ {$value} !== null ? number_format((float) {$value}, 2) : '—' }}",
                $field->isText() => "{{ \\Illuminate\\Support\\Str::limit((string) {$value}, 60) ?: '—' }}",
                $field->isJson() => "{{ {$value} ? \\Illuminate\\Support\\Str::limit(json_encode({$value}, JSON_UNESCAPED_UNICODE), 50) : '—' }}",
                default => "{{ filled({$value}) ? {$value} : '—' }}",
            };

            $class = $field->isDate() ? ' px-4 py-3 whitespace-nowrap' : ' px-4 py-3';
            $cells[] = "              <td class=\"{$class}\">\n                {$content}\n              </td>";
        }

        return implode("\n", $cells);
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderShowRows(ModelInfo $info, array $fields): string
    {
        $variable = '$'.$info->variable();
        $rows = [];

        foreach ($fields as $field) {
            $value = $variable.'->'.$field->name;

            $content = match (true) {
                $field->isBoolean() => "@if({$value})\n"
                    ."                        <span class=\"inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-700\">نعم</span>\n"
                    ."                    @else\n"
                    ."                        <span class=\"inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-slate-500\">لا</span>\n"
                    ."                    @endif",
                $field->type === 'date' => "{{ {$value}?->format('Y-m-d') ?? '—' }}",
                in_array($field->type, ['dateTime', 'timestamp'], true) => "<span dir=\"ltr\" class=\"inline-block\">{{ {$value}?->format('Y-m-d H:i') ?? '—' }}</span>",
                $field->type === 'time' => "{{ {$value}?->format('H:i') ?? '—' }}",
                $field->type === 'decimal' => "{{ {$value} !== null ? number_format((float) {$value}, 2) : '—' }}",
                $field->isText() => "{!! nl2br(e({$value})) !!}",
                $field->isJson() => "<pre class=\"overflow-x-auto rounded-lg bg-slate-50 p-3 text-xs\">{{ json_encode({$value}, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>",
                default => "{{ filled({$value}) ? {$value} : '—' }}",
            };

            $rows[] = "                <div class=\"grid gap-1 py-4 sm:grid-cols-3\">\n"
                ."                    <dt class=\"text-sm font-bold text-slate-500\">".e($field->label())."</dt>\n"
                ."                    <dd class=\"text-sm text-slate-800 sm:col-span-2\">{$content}</dd>\n"
                ."                </div>";
        }

        return implode("\n", $rows);
    }

    /**
     * @param  array<int, Field>  $fields
     */
    private function renderFormFields(ModelInfo $info, array $fields): string
    {
        $variable = '$'.$info->variable();
        $blocks = [];

        foreach ($fields as $field) {
            $name = $field->name;
            $id = $field->name;
            $label = e($field->label());
            $required = $field->nullable ? '' : ' <span class="text-rose-500">*</span>';
            $span = ($field->isText() || $field->isJson()) ? ' sm:col-span-2' : '';
            $errorClass = "@error('{$name}') border-rose-400 @else border-slate-300 @enderror";
            $baseInput = "class=\"w-full rounded-lg border {$errorClass} bg-white px-3 py-2 text-sm text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-200\"";
            $error = "                    @error('{$name}')\n"
                ."                        <p class=\"mt-1 text-xs font-bold text-rose-600\">{{ \$message }}</p>\n"
                ."                    @enderror";

            if ($field->isBoolean()) {
                $blocks[] = "                <div class=\"rounded-lg border border-slate-200 bg-slate-50/60 px-4 py-3\">\n"
                    ."                    <input type=\"hidden\" name=\"{$name}\" value=\"0\">\n"
                    ."                    <label for=\"{$id}\" class=\"flex cursor-pointer items-center gap-2 text-sm font-bold text-slate-700\">\n"
                    ."                        <input type=\"checkbox\" id=\"{$id}\" name=\"{$name}\" value=\"1\" @checked(old('{$name}', {$variable}->{$name}))\n"
                    ."                               class=\"h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500\">\n"
                    ."                        {$label}\n"
                    ."                    </label>\n"
                    .$error."\n"
                    ."                </div>";

                continue;
            }

            $oldValue = $field->isDate()
                ? "old('{$name}', optional({$variable}->{$name})?->format('".($field->type === 'date' ? 'Y-m-d' : ($field->type === 'time' ? 'H:i' : 'Y-m-d\\TH:i'))."'))"
                : "old('{$name}', {$variable}->{$name})";

            if ($field->isText() || $field->isJson()) {
                $rows = $field->type === 'longText' ? 8 : 5;
                $placeholder = $field->isJson() ? 'JSON — مثال: {"key": "value"}' : e($field->placeholder());
                $input = "<textarea id=\"{$id}\" name=\"{$name}\" rows=\"{$rows}\" placeholder=\"{$placeholder}\" {$baseInput}>{{ {$oldValue} }}</textarea>";
            } else {
                $type = $field->inputType();
                $step = $field->inputStep();
                $stepAttribute = $step ? " step=\"{$step}\"" : '';
                $placeholder = e($field->placeholder());
                $input = "<input type=\"{$type}\" id=\"{$id}\" name=\"{$name}\" value=\"{{ {$oldValue} }}\"{$stepAttribute} placeholder=\"{$placeholder}\" {$baseInput}>";
            }

            $blocks[] = "                <div class=\"grid gap-1{$span}\">\n"
                ."                    <label for=\"{$id}\" class=\"text-sm font-bold text-slate-700\">{$label}{$required}</label>\n"
                ."                    {$input}\n"
                .$error."\n"
                ."                </div>";
        }

        return implode("\n", $blocks);
    }

    private function summary(ModelInfo $info): void
    {
        $this->newLine();
        $this->info('تم توليد CRUD لـ '.$info->model);

        if ($this->created !== []) {
            $this->newLine();
            $this->line('الملفات اللي اتكتبت:');
            foreach ($this->created as $file) {
                $this->line('  ✓ '.$file);
            }
        }

        if ($this->skipped !== []) {
            $this->newLine();
            $this->warn('ملفات موجودة بالفعل واتخطت (استخدم --force للاستبدال):');
            foreach ($this->skipped as $file) {
                $this->line('  - '.$file);
            }
        }

        $this->newLine();
        $this->line('الخطوة الجاية:');
        $this->line('  php artisan migrate');
        $this->line('  افتح: /'.$info->routeUri());
    }
}
