..  include:: /Includes.rst.txt

..  _migration:

====================================
Migration From the TYPO3 v13 Version
====================================

The version for TYPO3 v14 has a new structure and is not compatible with files in :path:`Configuration/Instruction/`.

..  list-table::
    :header-rows: 1
    :widths: 45 55

    *   -   Before
        -   Now
    *   -   ``Configuration/Instruction/*.php`` returning ``new FieldButton(…)``
        -   ``fieldButtons`` in :file:`Configuration/Highlevel.yaml`, or a class with ``#[FieldButton]``
    *   -   ``target: 'tt_content.header'``
        -   ``field: tt_content.header``
    *   -   ``target: 'sys_file_metadata.uid:alternative'``
        -   ``field: sys_file_metadata.alternative``. The file is found automatically.
    *   -   A list of callbacks
        -   :ref:`!Steps <steps>`, or a few lines of PHP
    *   -   ``FileReferenceIdToFileIdCallback``
        -   Not needed
    *   -   ``FileIdToFileContentCallback``
        -   ``!FileContent``, or a ``File`` parameter
    *   -   ``Base64EncodeCallback``
        -   ``!Base64Encode``, or ``base64_encode()``
    *   -   ``RestRequestCallback``
        -   ``!RestRequest``, or ``JsonClient``
    *   -   ``requestStructure: 'image.raw'``
        -   ``json`` with :yaml:`!Previous` where the value belongs
    *   -   ``additionalRequestStructure``
        -   ``json``
    *   -   ``responseValuePath``
        -   ``responsePath``
    *   -   ``errorMessagePath``
        -   ``errorPath``
    *   -   ``ConfigurationValueCallback``
        -   ``!Setting``, or ``#[ExtensionSetting]``

Example
-------

Before, with a second file for ``sys_file_reference``:

..  code-block:: php
    :caption: EXT:alttext/Configuration/Instruction/FileMetadata.php

    return new FieldButton(
        target: 'sys_file_metadata.uid:alternative',
        label: 'Generate Text Alternative',
        icon: 'EXT:alttext/Resources/Public/Icons/AltText.svg',
        callback: [
            FileIdToFileContentCallback::class,
            Base64EncodeCallback::class,
            new RestRequestCallback(
                url: 'https://alttext.ai/api/v1/images',
                requestStructure: 'image.raw',
                responseValuePath: 'alt_text',
                httpMethod: 'POST',
                headers: [
                    'X-API-Key' => new ConfigurationValueCallback('apiKey'),
                ],
                additionalRequestStructure: [
                    'overwrite' => true,
                ]
            )
        ],
    );

Now, for both tables:

..  literalinclude:: /Examples/_AltText.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml
