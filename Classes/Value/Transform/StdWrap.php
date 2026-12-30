<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\TypoScript\TypoScriptService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * Applies TypoScript stdWrap functions to a value.
 *
 * Only functions that format text and work without a frontend page are allowed. Never add functions that evaluate
 * their content, such as insertData and dataWrap: the content comes from editors and remote services, and
 * "{DB:be_users:1:password}" would be replaced with the actual database value.
 */
#[YamlValue('StdWrap')]
final readonly class StdWrap implements ValueProvider
{
    /**
     * In the order stdWrap runs them, which does not depend on the order in the configuration.
     */
    public const FUNCTIONS = [
        'override', 'ifNull', 'ifEmpty', 'ifBlank', 'listNum', 'trim', 'strPad', 'split', 'replacement', 'char',
        'intval', 'hash', 'round', 'numberFormat', 'date', 'strtotime', 'case', 'bytes', 'substring', 'cropHTML',
        'stripHtml', 'crop', 'rawUrlEncode', 'htmlSpecialChars', 'br', 'brTag', 'innerWrap', 'wrap', 'noTrimWrap',
        'outerWrap',
    ];

    public function __construct(
        private TypoScriptService $typoScriptService,
        private string|ValueProvider $value,
        private array $functions,
    ) {
    }

    public function resolve(Context $context): string
    {
        $renderer = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $renderer->setRequest($context->getRequest());
        $renderer->start($context->getRecord(), $context->getTable());

        return (string)$renderer->stdWrap(
            ValueResolver::text($this->value, $context),
            $this->typoScriptService->convertPlainArrayToTypoScriptArray(
                ValueResolver::resolveAll($this->functions, $context)
            )
        );
    }

    /**
     * Puts functions in the order that validate() expects. Everything else comes after them.
     *
     * @param array<string, mixed> $arguments
     * @return array<string, mixed>
     */
    public static function sort(array $arguments): array
    {
        return [...array_intersect_key(array_flip(self::FUNCTIONS), $arguments), ...$arguments];
    }

    /**
     * @param list<string> $functions
     * @throws \InvalidArgumentException
     */
    public static function validate(array $functions): void
    {
        $unsupported = array_diff($functions, self::FUNCTIONS);

        if ($unsupported !== []) {
            throw new \InvalidArgumentException(sprintf(
                '"!StdWrap" does not support "%s". Available: %s.',
                implode('", "', $unsupported),
                implode(', ', self::FUNCTIONS)
            ), 1767267819);
        }

        $actualOrder = array_values(array_intersect(self::FUNCTIONS, $functions));

        if ($actualOrder !== $functions) {
            throw new \InvalidArgumentException(sprintf(
                'stdWrap always runs these functions in the order %s. Write them in that order, or use one "!StdWrap" '
                . 'per step in "!Steps".',
                implode(', ', $actualOrder)
            ), 1767267820);
        }
    }
}
