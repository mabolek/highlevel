<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\EventListener;

use Mabolek\Highlevel\Registry\FieldButtonRegistry;
use Mabolek\Highlevel\Registry\FieldTargets;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\AfterTcaCompilationEvent;

/**
 * Adds the registered buttons to the TCA of their target fields.
 */
final readonly class AddFieldButtonsToTca
{
    public function __construct(
        private FieldButtonRegistry $registry,
        private FieldTargets $fieldTargets,
    ) {
    }

    #[AsEventListener('highlevel/field-buttons/tca')]
    public function addToTca(AfterTcaCompilationEvent $event): void
    {
        $tca = $event->getTca();

        foreach ($this->registry->all() as $identifier => $button) {
            foreach ($this->fieldTargets->resolve($button, $event->getTca()) as [$table, $field]) {
                $tca[$table]['columns'][$field]['config']['fieldControl'][$identifier] = [
                    'renderType' => 'highlevelFieldButton',
                    'options' => ['identifier' => $identifier],
                ];
            }
        }

        $event->setTca($tca);
    }
}
