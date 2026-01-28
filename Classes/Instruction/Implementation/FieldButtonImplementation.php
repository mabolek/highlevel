<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Implementation;

use Mabolek\Highlevel\Backend\Form\AbstractNodeRenderFacetImplementor;
use Mabolek\Highlevel\Instruction\Implementation\Facet\AbstractNodeRenderFacet;
use Mabolek\Highlevel\Instruction\Implementation\Facet\AjaxControllerFacet;
use Mabolek\Highlevel\Instruction\Implementation\Facet\ExtLocalconfFacet;
use Mabolek\Highlevel\Instruction\Implementation\Facet\IconsFacet;
use Mabolek\Highlevel\Instruction\Implementation\Facet\TcaOverridesFacet;
use Mabolek\Highlevel\Instruction\InstructionRuntimeException;
use Mabolek\Highlevel\Instruction\TargetRepresentation\TargetTableSourceAndField;
use TYPO3\CMS\Core\Imaging\IconProvider\BitmapIconProvider;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Instruction to add a button next to a field in a backend form.
 *
 * @phpstan-ignore complexity.classLike
 */
final class FieldButtonImplementation extends AbstractImplementation implements ExtLocalconfFacet, IconsFacet, TcaOverridesFacet, AjaxControllerFacet, AbstractNodeRenderFacet
{
    private ?string $iconIdentifier = null;

    public function __invoke(string $value): string
    {
        $callbackChain = $this->getConfiguration()->getCallback();

        if (!is_array($callbackChain)) {
            $callbackChain = [$callbackChain];
        }

        foreach ($callbackChain as $callback) {
            $value = ($this->strictBind($callback))($value);
        }

        return $value;
    }

    public function extLocalconfFacet(): void
    {
        // @phpstan-ignore-next-line
        $nextRegistrySlot = max(array_keys($GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'])) + 1;

        // @phpstan-ignore-next-line
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][$nextRegistrySlot] = [
            'nodeName' => $this->getIdentifier(),
            'priority' => 30,
            'class' => AbstractNodeRenderFacetImplementor::class,
        ];
    }

    public function iconsFacet(): array
    {
        $icon = $this->getConfiguration()->getIcon();

        $iconIdentifier = $this->getIconIdentifier($icon);

        // If the icon references an existing icon identifier, we don't need to register a new icon.
        if ($iconIdentifier !== $this->getIdentifier()) {
            return [];
        }

        $iconProvider = BitmapIconProvider::class;

        if (str_ends_with($this->getConfiguration()->getIcon(), '.svg')) {
            $iconProvider = SvgIconProvider::class;
        }

        return [
            $iconIdentifier => [
                'provider' => $iconProvider,
                'source' => $icon,
            ],
        ];
    }

    /**
     * @phpstan-ignore complexity.functionLike
     */
    public function tcaOverridesFacet(): void
    {
        if (!$this->getConfiguration()->getTarget()->isValidSchema()) {
            return;
        }

        $table = $this->getConfiguration()->getTarget()->getTable();
        $field = $this->getConfiguration()->getTarget()->getTargetField();

        // @phpstan-ignore-next-line offsetAccess.nonOffsetAccessible
        $GLOBALS['TCA'][$table]['columns'][$field]['config']['fieldControl'][$this->getIdentifier()] = [
            'renderType' => $this->getIdentifier(),
        ];
    }

    /**
     * @param array<int|string, mixed> $data
     * @return array<string, mixed>
     */
    public function ajaxControllerFacet(array $data): array
    {
        $value = $data['value'] ?? null;

        if (!is_string($value)) {
            throw new InstructionRuntimeException(
                'Expected $data[value] to contain string, but received ' . gettype($value) . '.',
                1769162993085
            );
        }

        $value = $this($value);

        return [
            'value' => $value,
        ];
    }

    public function abstractNodeRenderFacet(array $data): array
    {
        // @phpstan-ignore-next-line binaryOp.invalid
        $sourceName = '[' . $data['tableName'] . ']'
            . '[' . $data['vanillaUid'] . ']'
            . '[' . $this->getConfiguration()->getTarget()->getTargetField() . ']';

        return [
            'iconIdentifier' => $this->getIconIdentifier(),
            'title' => $this->getConfiguration()->getLabel(),
            'linkAttributes' => [
                'class' => 'highlevelFieldButton ',
                'data-highlevel-identifier' => $this->getIdentifier(),
                'data-highlevel-source-name' => $sourceName,
                'data-highlevel-target-name' => $data['elementBaseName'],
            ],
            'javaScriptModules' => [JavaScriptModuleInstruction::create('@mabolek/highlevel/FieldButton.js')],
        ];
    }

    /**
     * Returns the icon identifier for the button by checking if $icon is an icon file or an icon identifier.
     *
     * @param string|null $icon
     * @return string
     */
    private function getIconIdentifier(?string $icon = null): string
    {
        if ($this->iconIdentifier !== null) {
            return $this->iconIdentifier;
        }

        if ($icon === null) {
            $icon = $this->getConfiguration()->getIcon();
        }

        if (!file_exists(GeneralUtility::getFileAbsFileName($icon))) {
            return $icon;
        }

        $this->iconIdentifier = $this->getIdentifier();

        return $this->iconIdentifier;
    }
}
