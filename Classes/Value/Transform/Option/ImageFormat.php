<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform\Option;

enum ImageFormat: string
{
    case Avif = 'avif';
    case Gif = 'gif';
    case Jpg = 'jpg';
    case Png = 'png';
    case Webp = 'webp';
}
