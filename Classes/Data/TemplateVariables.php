<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Data;

final class TemplateVariables
{
    /**
     * An object has names for its parts. Everything else, such as a text or a list, is available as "value".
     *
     * @return array<string, mixed>
     */
    public static function create(mixed $value): array
    {
        return is_array($value) && $value !== [] && !array_is_list($value) ? $value : ['value' => $value];
    }
}
