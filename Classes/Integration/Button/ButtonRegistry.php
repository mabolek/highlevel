<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Integration\Registry;

final readonly class ButtonRegistry extends Registry
{
    /**
     * @param class-string<Button> $kind
     * @return array<string, array> Identifier => configuration
     */
    public function findByKind(string $kind, string $table): array
    {
        return array_filter(
            $this->all(),
            static fn(array $button): bool => $button['kind'] === $kind && in_array($table, $button['tables'], true)
        );
    }
}
