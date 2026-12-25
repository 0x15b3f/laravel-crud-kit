<?php

namespace CrudKit\Support;

use InvalidArgumentException;

class FieldParser
{
    /**
     * تحويل مدخلات الأمر إلى كائنات Field.
     *
     * الصيغ المدعومة:
     *   title:string
     *   body:text?
     *   price:decimal:السعر
     *   notes
     *
     * @param  array<int, string>  $raw
     * @return array<int, Field>
     */
    public static function parse(array $raw): array
    {
        $fields = [];

        foreach ($raw as $definition) {
            $definition = trim((string) $definition);

            if ($definition === '') {
                continue;
            }

            $parts = explode(':', $definition);

            $name = trim(array_shift($parts));
            $type = 'string';
            $label = null;

            if ($parts !== []) {
                $type = trim(array_shift($parts));
            }

            if ($parts !== []) {
                $label = trim(implode(':', $parts));
            }

            $nullable = str_ends_with($type, '?');
            $type = rtrim($type, '?');

            if (! preg_match('/^[a-z_][a-z0-9_]*$/i', $name)) {
                throw new InvalidArgumentException("اسم الحقل غير صالح: {$name}. استخدم حروف إنجليزية وأرقام وشرطات سفلية.");
            }

            if (! in_array($type, Field::TYPES, true)) {
                $supported = implode(', ', Field::TYPES);

                throw new InvalidArgumentException("نوع الحقل غير مدعوم: {$type}. الأنواع المتاحة: {$supported}.");
            }

            if (isset($fields[$name])) {
                throw new InvalidArgumentException("الحقل مكرر: {$name}.");
            }

            $fields[$name] = new Field(
                name: $name,
                type: $type,
                nullable: $nullable,
                label: $label !== '' ? $label : null,
            );
        }

        return array_values($fields);
    }
}
