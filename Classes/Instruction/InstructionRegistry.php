<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction;

use Mabolek\Highlevel\Instruction\Implementation\AbstractImplementation;

final class InstructionRegistry
{
    private const BY_ID_KEY = '_byId';

    /**
     * @var array<string, AbstractImplementation[]>
     */
    private static array $instructions = [];

    public function register(AbstractImplementation $instruction): void
    {
        if (array_key_exists($instruction->getIdentifier(), self::$instructions[self::BY_ID_KEY] ?? [])) {
            return;
        }

        self::$instructions[self::BY_ID_KEY][$instruction->getIdentifier()] = $instruction;

        foreach ([$instruction::class, ...class_parents($instruction), ...class_implements($instruction)] as $fqcn) {
            self::$instructions[$fqcn][] = $instruction;
        }
    }

    /**
     * @param class-string $fqcn
     * @return AbstractImplementation[]
     */
    public function getInstructionsByClassOrInterface(string $fqcn): array
    {
        return self::$instructions[$fqcn] ?? [];
    }

    public function hasInstruction(string $identifier): bool
    {
        return self::getInstruction($identifier) !== null;
    }

    public function getInstruction(string $identifier): ?AbstractImplementation
    {
        return self::$instructions[self::BY_ID_KEY][$identifier] ?? null;
    }

    /**
     * @return AbstractImplementation[]
     */
    public function getAllInstructions(): array
    {
        return self::$instructions[self::BY_ID_KEY];
    }
}
