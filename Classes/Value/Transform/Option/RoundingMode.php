<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform\Option;

enum RoundingMode: string
{
    case Nearest = 'nearest';
    case Up = 'up';
    case Down = 'down';
}
