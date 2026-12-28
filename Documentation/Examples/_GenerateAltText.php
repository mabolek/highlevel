<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Http\JsonClient;
use Mabolek\Highlevel\Integration\FieldButton\FieldButton;
use Mabolek\Highlevel\Settings\ExtensionSetting;
use TYPO3\CMS\Core\Resource\File;

#[FieldButton(
    ['sys_file_metadata.alternative', 'sys_file_reference.alternative'],
    label: 'Generate Text Alternative',
    icon: 'EXT:my_extension/Resources/Public/Icons/AltText.svg',
)]
final readonly class GenerateAltText
{
    public function __construct(
        private JsonClient $http,
        #[ExtensionSetting('my_extension', 'apiKey')]
        private string $apiKey,
    ) {}

    public function __invoke(File $file): string
    {
        return $this->http->post(
            'https://alttext.ai/api/v1/images',
            json: ['image' => ['raw' => base64_encode($file->getContents())], 'overwrite' => true],
            headers: ['X-API-Key' => $this->apiKey],
            errorPath: 'error',
        )->string('alt_text');
    }
}
