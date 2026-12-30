<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform\Option;

enum LetterCase: string
{
    case Upper = 'upper';
    case Lower = 'lower';
    case Capitalize = 'capitalize';
    case UpperFirst = 'upperFirst';
    case LowerFirst = 'lowerFirst';
    case UpperCamelCase = 'upperCamelCase';
    case LowerCamelCase = 'lowerCamelCase';
}
