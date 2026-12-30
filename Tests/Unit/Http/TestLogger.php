<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Http;

use Psr\Log\AbstractLogger;

final class TestLogger extends AbstractLogger
{
    /** @var list<array{string, array}> Message and context */
    public array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = [(string)$message, $context];
    }
}
