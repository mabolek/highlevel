<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Cache\WholeContext;
use Mabolek\Highlevel\Value\Condition\All;
use Mabolek\Highlevel\Value\Condition\Any;
use Mabolek\Highlevel\Value\Flow\Cache;
use Mabolek\Highlevel\Value\Flow\IfElse;
use Mabolek\Highlevel\Value\Flow\Previous;
use Mabolek\Highlevel\Value\Flow\Steps;
use Mabolek\Highlevel\Value\Flow\StopQuietly;
use Mabolek\Highlevel\Value\Flow\StopWithError;
use Mabolek\Highlevel\Value\Flow\SwitchCase;
use Mabolek\Highlevel\Value\Source\Request\Request;
use Mabolek\Highlevel\Value\Structure;
use Mabolek\Highlevel\Value\TransformedValue;
use Symfony\Component\DependencyInjection\Definition;

/**
 * Wraps values in a Cache and finds out what they depend on, so that nobody has to think about cache keys.
 */
final class CacheDefinitionFactory
{
    /** The result of transformers here depends on their arguments only. */
    private const OWN_NAMESPACE = 'Mabolek\\Highlevel\\Value\\';

    /** The result of these depends on their arguments only. */
    private const WITHOUT_OWN_DEPENDENCIES = [
        All::class,
        Any::class,
        IfElse::class,
        StopQuietly::class,
        StopWithError::class,
        Structure::class,
        SwitchCase::class,
    ];

    /**
     * @param array $options "lifetime" and "stale"
     * @throws \InvalidArgumentException
     */
    public function create(mixed $value, array $options): Definition
    {
        if (!$value instanceof Definition) {
            throw new \InvalidArgumentException('The "value" of "!Cache" must be a tag, not plain text.', 1767267852);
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
            TransformedValue::class => $this->findDependenciesOfTransformer($arguments, $isPreviousKnown),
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
    private function findDependenciesOfTransformer(array $arguments, bool $isPreviousKnown): array
    {
        $transformer = $arguments['$transformer'];
        $class = $transformer->getClass();

        $dependencies = [
            ...$this->findDependencies($arguments['$value'], $isPreviousKnown),
            ...$this->findDependencies($transformer->getArguments(), $isPreviousKnown),
        ];

        // The ones that come with Highlevel only need the context for their arguments.
        if (is_subclass_of($class, CacheKeyPart::class)) {
            $dependencies[] = $transformer;
        } elseif (
            !str_starts_with($class, self::OWN_NAMESPACE)
            && TransformerSignature::fromClass($class)->context !== ''
        ) {
            $dependencies[] = DefinitionFactory::create(WholeContext::class);
        }

        return $dependencies;
    }

    /**
     * What a value reads itself, without its arguments
     *
     * @return list<Definition>
     */
    private function findOwnDependencies(Definition $definition): array
    {
        $class = (string)$definition->getClass();

        if (is_subclass_of($class, CacheKeyPart::class)) {
            return [$definition];
        }

        // Only the ones that come with Highlevel. Nobody knows what those of other extensions read.
        if (is_subclass_of($class, Request::class) || in_array($class, self::WITHOUT_OWN_DEPENDENCIES, true)) {
            return [];
        }

        return [DefinitionFactory::create(WholeContext::class)];
    }
}
