<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Attribute;

use Mabolek\Highlevel\Registry\ExtensionSettings;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Injects one extension configuration value, or supplies the target fields of a #[FieldButton].
 *
 * HIGHLEVEL_<EXTKEY>_<SETTING> in the environment takes precedence.
 */
#[\Attribute(\Attribute::TARGET_PARAMETER)]
final class ExtensionSetting extends Autowire
{
    public function __construct(
        public readonly string $extensionKey,
        public readonly string $setting,
    ) {
        parent::__construct(expression: sprintf(
            'service(%s).get(%s, %s)',
            json_encode(ExtensionSettings::class),
            json_encode($extensionKey),
            json_encode($setting),
        ));
    }
}
