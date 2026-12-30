<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldInformation;

use Mabolek\Highlevel\Integration\Field\FieldTargets;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Configuration\Event\AfterTcaCompilationEvent;

/**
 * Adds the registered information to the TCA of their target fields.
 */
final readonly class AddFieldInformationToTca
{
    public function __construct(
        private FieldInformationRegistry $registry,
        private FieldTargets $fieldTargets,
    ) {
    }

    #[AsEventListener('highlevel/field-information/tca')]
    public function addToTca(AfterTcaCompilationEvent $event): void
    {
        $tca = $event->getTca();

        foreach ($this->registry->all() as $identifier => $information) {
            foreach ($this->fieldTargets->resolve($information, $event->getTca()) as [$table, $field]) {
                $tca[$table]['columns'][$field]['config'][FieldInformationRegistry::TCA_KEY][$identifier] = [
                    'renderType' => 'highlevelFieldInformation',
                    'options' => ['identifier' => $identifier],
                ];
            }
        }

        $event->setTca($tca);
    }
}
