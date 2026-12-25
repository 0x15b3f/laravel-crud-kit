<?php

namespace CrudKit\Support;

use Illuminate\Support\Str;

class ModelInfo
{
    public function __construct(
        public readonly string $model,
        public readonly string $prefix = '',
        public readonly ?string $singularLabel = null,
        public readonly ?string $pluralLabel = null,
    ) {
    }

    public static function from(string $name, string $prefix = '', ?string $singularLabel = null, ?string $pluralLabel = null): self
    {
        return new self(Str::studly($name), trim($prefix, '/'), $singularLabel, $pluralLabel);
    }

    public function plural(): string
    {
        return Str::pluralStudly($this->model);
    }

    public function table(): string
    {
        return Str::snake($this->plural());
    }

    public function variable(): string
    {
        return Str::camel($this->model);
    }

    public function variables(): string
    {
        return Str::camel($this->plural());
    }

    public function baseRouteName(): string
    {
        return Str::kebab($this->plural());
    }

    public function routeName(): string
    {
        return $this->prefix !== '' ? $this->prefix.'.'.$this->baseRouteName() : $this->baseRouteName();
    }

    public function routeUri(): string
    {
        return $this->prefix !== '' ? $this->prefix.'/'.$this->baseRouteName() : $this->baseRouteName();
    }

    public function viewPath(): string
    {
        return $this->prefix !== '' ? $this->prefix.'/'.$this->baseRouteName() : $this->baseRouteName();
    }

    public function viewDirectory(): string
    {
        return trim((string) config('crud-kit.views_path', 'resources/views'), '/').'/'.$this->viewPath();
    }

    public function controller(): string
    {
        return $this->model.'Controller';
    }

    public function request(): string
    {
        return $this->model.'Request';
    }

    public function migrationName(): string
    {
        return 'create_'.$this->table().'_table';
    }

    public function singularLabel(): string
    {
        return $this->singularLabel ?: Str::headline($this->model);
    }

    public function pluralLabel(): string
    {
        return $this->pluralLabel ?: ($this->singularLabel ?: Str::headline($this->plural()));
    }
}
