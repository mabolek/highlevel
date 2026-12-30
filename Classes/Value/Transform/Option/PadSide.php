<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform\Option;

enum PadSide: string
{
    case Left = 'left';
    case Right = 'right';
    case Both = 'both';
}
