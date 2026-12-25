<?php

namespace CrudKit\Support;

use Illuminate\Support\Str;

class Field
{
    /**
     * الأنواع المدعومة وطريقة كتابتها في الأمر.
     */
    public const TYPES = [
        'string', 'text', 'longText', 'integer', 'bigInteger', 'smallInteger', 'tinyInteger',
        'boolean', 'decimal', 'float', 'date', 'dateTime', 'timestamp', 'time',
        'email', 'url', 'json', 'uuid', 'ip',
    ];

    public function __construct(
        public readonly string $name,
        public readonly string $type = 'string',
        public readonly bool $nullable = false,
        public readonly ?string $label = null,
    ) {
    }

    public function label(): string
    {
        if ($this->label) {
            return $this->label;
        }

        $map = (array) config('crud-kit.labels', []);

        return $map[$this->name] ?? Str::headline($this->name);
    }

    public function isBoolean(): bool
    {
        return $this->type === 'boolean';
    }

    public function isText(): bool
    {
        return in_array($this->type, ['text', 'longText'], true);
    }

    public function isDate(): bool
    {
        return in_array($this->type, ['date', 'dateTime', 'timestamp', 'time'], true);
    }

    public function isNumeric(): bool
    {
        return in_array($this->type, ['integer', 'bigInteger', 'smallInteger', 'tinyInteger', 'decimal', 'float'], true);
    }

    public function isJson(): bool
    {
        return $this->type === 'json';
    }

    /**
     * هل الحقل يصلح للبحث فيه في صفحة العرض.
     */
    public function isSearchable(): bool
    {
        return in_array($this->type, ['string', 'text', 'longText', 'email', 'url'], true);
    }

    /**
     * سطر العمود في الميجريشن.
     */
    public function migrationLine(): string
    {
        $method = match ($this->type) {
            'text' => 'text',
            'longText' => 'longText',
            'integer' => 'integer',
            'bigInteger' => 'bigInteger',
            'smallInteger' => 'smallInteger',
            'tinyInteger' => 'tinyInteger',
            'boolean' => 'boolean',
            'decimal' => 'decimal',
            'float' => 'float',
            'date' => 'date',
            'dateTime' => 'dateTime',
            'timestamp' => 'timestamp',
            'time' => 'time',
            'json' => 'json',
            'uuid' => 'uuid',
            default => 'string',
        };

        $arguments = "'{$this->name}'";

        if ($this->type === 'decimal') {
            $arguments .= ', 12, 2';
        }

        if ($this->isBoolean()) {
            return "            \$table->{$method}({$arguments})->default(false);";
        }

        $line = "\$table->{$method}({$arguments})";

        if ($this->nullable) {
            $line .= '->nullable()';
        }

        return "            {$line};";
    }

    /**
     * قواعد التحقق في الفورم ريكوست.
     *
     * @return array<int, string>
     */
    public function rules(): array
    {
        $rules = [$this->nullable ? 'nullable' : 'required'];

        $typeRules = match ($this->type) {
            'string' => ['string', 'max:255'],
            'email' => ['string', 'email', 'max:255'],
            'url' => ['string', 'url', 'max:255'],
            'ip' => ['string', 'ip'],
            'text' => ['string', 'max:5000'],
            'longText' => ['string', 'max:20000'],
            'integer', 'bigInteger', 'smallInteger', 'tinyInteger' => ['integer'],
            'boolean' => ['boolean'],
            'decimal', 'float' => ['numeric'],
            'date', 'dateTime', 'timestamp' => ['date'],
            'time' => ['date_format:H:i'],
            'json' => ['array'],
            'uuid' => ['uuid'],
            default => ['string', 'max:255'],
        };

        return array_merge($rules, $typeRules);
    }

    public function cast(): ?string
    {
        return match ($this->type) {
            'boolean' => 'boolean',
            'date' => 'date',
            'dateTime', 'timestamp' => 'datetime',
            'decimal' => 'decimal:2',
            'float' => 'float',
            'json' => 'array',
            'integer', 'bigInteger', 'smallInteger', 'tinyInteger' => 'integer',
            default => null,
        };
    }

    public function inputType(): string
    {
        return match ($this->type) {
            'email' => 'email',
            'url' => 'url',
            'date' => 'date',
            'dateTime', 'timestamp' => 'datetime-local',
            'time' => 'time',
            'integer', 'bigInteger', 'smallInteger', 'tinyInteger', 'decimal', 'float' => 'number',
            default => 'text',
        };
    }

    public function inputStep(): ?string
    {
        return match ($this->type) {
            'decimal' => '0.01',
            'float' => 'any',
            'integer', 'bigInteger', 'smallInteger', 'tinyInteger' => '1',
            default => null,
        };
    }

    public function placeholder(): string
    {
        return 'اكتب '.$this->label();
    }
}
