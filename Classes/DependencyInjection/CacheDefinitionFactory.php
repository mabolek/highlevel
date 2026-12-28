<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Cache\WholeContext;
use Mabolek\Highlevel\Context\ElementContext;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\Base64Encode;
use Mabolek\Highlevel\Value\Cache;
use Mabolek\Highlevel\Value\FileContent;
use Mabolek\Highlevel\Value\InvokableValue;
use Mabolek\Highlevel\Value\Previous;
use Mabolek\Highlevel\Value\RestRequest;
use Mabolek\Highlevel\Value\StdWrap;
use Mabolek\Highlevel\Value\Steps;
use Symfony\Component\DependencyInjection\Definition;
use TYPO3\CMS\Core\Resource\File;

/**
 * Wraps values in a Cache and finds out what they depend on, so that nobody has to think about cache keys.
 */
final class CacheDefinitionFactory
{
    /** Objects whose result depends on their arguments only */
    private const PURE = [Base64Encode::class, RestRequest::class, StdWrap::class];

    /**
     * @param array $options "lifetime" and "stale"
     * @throws \InvalidArgumentException
     */
    public function create(mixed $value, array $options): Definition
    {
        if (!$value instanceof Definition) {
            throw new \InvalidArgumentException('The "value" of "!Cache" must be an object.', 1767267852);
        }

        $unknown = array_diff(array_keys($options), ['lifetime', 'stale']);

        if ($unknown !== []) {
            throw new \InvalidArgumentException(
                'Unknown cache option "' . implode('", "', $unknown) . '". Available: lifetime, stale.',
                1767267853
            );
        }

        if (!is_int($options['lifetime'] ?? null) || $options['lifetime'] < 1) {
            throw new \InvalidArgumentException('A cache needs a "lifetime" in seconds.', 1767267854);
        }

        return DefinitionFactory::create(Cache::class, [
            ...$options,
            'value' => $value,
            'configuration' => hash('sha256', serialize($this->describe($value))),
            'dependencies' => $this->findDependencies($value),
        ]);
    }

    /**
     * Class names and arguments, so that the same configuration shares its cache wherever it is used.
     */
    private function describe(mixed $value): mixed
    {
        return match (true) {
            $value instanceof Definition => [$value->getClass(), $this->describe($value->getArguments())],
            is_array($value) => array_map($this->describe(...), $value),
            default => $value,
        };
    }

    /**
     * @param bool $isPreviousKnown Whether the previous result is already covered by the dependencies of earlier steps
     * @return list<Definition> Definitions of CacheKeyPart objects
     */
    private function findDependencies(mixed $value, bool $isPreviousKnown = false): array
    {
        if (is_array($value)) {
            return array_merge(
                ...array_map(
                    fn(mixed $item): array => $this->findDependencies($item, $isPreviousKnown),
                    array_values($value)
                )
            );
        }

        if (!$value instanceof Definition) {
            return [];
        }

        $arguments = $value->getArguments();

        return match ($value->getClass()) {
            Previous::class => $isPreviousKnown ? [] : [$value],
            Cache::class => $this->findDependencies($arguments['$value'], $isPreviousKnown),
            Steps::class => $this->findDependenciesOfSteps($arguments['$steps'], $isPreviousKnown),
            InvokableValue::class => $this->findDependenciesOfInvokable($arguments, $isPreviousKnown),
            default => [
                ...$this->findDependencies($arguments, $isPreviousKnown),
                ...$this->findOwnDependencies($value),
            ],
        };
    }

    /**
     * The result of a step follows from the steps before it. Only the first one looks outside.
     *
     * @param non-empty-list<Definition> $steps
     * @return list<Definition>
     */
    private function findDependenciesOfSteps(array $steps, bool $isPreviousKnown): array
    {
        return [
            ...$this->findDependencies($steps[0], $isPreviousKnown),
            ...$this->findDependencies(array_slice($steps, 1), true),
        ];
    }

    /**
     * @return list<Definition>
     */
    private function findDependenciesOfInvokable(array $arguments, bool $isPreviousKnown): array
    {
        $dependencies = $this->findDependencies($arguments['$value'] ?? null, $isPreviousKnown);

        if (in_array(File::class, $arguments['$parameters'], true)) {
            $dependencies[] = DefinitionFactory::create(FileContent::class);
        }

        if (array_intersect([FieldContext::class, ElementContext::class], $arguments['$parameters']) !== []) {
            $dependencies[] = DefinitionFactory::create(WholeContext::class);
        }

        return $dependencies;
    }

    /**
     * What an object reads itself, without its arguments
     *
     * @return list<Definition>
     */
    private function findOwnDependencies(Definition $definition): array
    {
        $class = (string)$definition->getClass();

        if (is_subclass_of($class, CacheKeyPart::class)) {
            return [$definition];
        }

        // Nested stdWrap options can read fields of the record.
        $hasNestedOptions = $class === StdWrap::class
            && array_filter($definition->getArgument('$functions'), is_array(...)) !== [];

        if (in_array($class, self::PURE, true) && !$hasNestedOptions) {
            return [];
        }

        return [DefinitionFactory::create(WholeContext::class)];
    }
}
