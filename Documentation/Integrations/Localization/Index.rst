..  include:: /Includes.rst.txt

..  _localization:

============
Localization
============

Every text that you write for people can be a label in a language file. Use TYPO3's ``LLL:`` syntax, in YAML and in PHP:

..  code-block:: yaml

    integrations:
      summarize: !FieldButton
        field: pages.abstract
        label: 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:summarize'
        fields:
          style:
            label: 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:style'
            type: input
            default: 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:style.default'
        value: !TextTemplate
          template: 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:prompt'
          value:
            title: !RecordField { name: title }
            style: !Input { name: style }

The language file is the same as for everything else in TYPO3:

..  code-block:: xml
    :caption: EXT:my_extension/Resources/Private/Language/locallang.xlf

    <?xml version="1.0" encoding="UTF-8"?>
    <xliff version="1.2" xmlns="urn:oasis:names:tc:xliff:document:1.2">
        <file source-language="en" datatype="plaintext" original="messages" date="2027-01-01T12:00:00Z">
            <body>
                <trans-unit id="summarize">
                    <source>Summarize Page</source>
                </trans-unit>
                <trans-unit id="style">
                    <source>Style</source>
                </trans-unit>
                <trans-unit id="style.default">
                    <source>friendly</source>
                </trans-unit>
                <trans-unit id="prompt">
                    <source>Describe a page called "{title}" in one {style} sentence.</source>
                </trans-unit>
            </body>
        </file>
    </xliff>


..  contents::
    :local:

Where Labels Work
-----------------

..  list-table::
    :header-rows: 1
    :widths: 30 70

    *   -   Where
        -   What
    *   -   **Integrations**
        -   ``label`` and ``description``
    *   -   **Input fields**
        -   ``label``, ``description``, ``default``, and the labels of ``items``
    *   -   **Values**
        -   Every text, also inside lists and the ``data`` of a request. For example, ``before`` and ``after`` of :ref:`!Wrap <yaml-wrap>`, ``template`` of :ref:`!TextTemplate <yaml-texttemplate>`, and ``message`` of :ref:`!StopWithError <yaml-stopwitherror>`
    *   -   **Exceptions in PHP**
        -   The message, if it starts with ``LLL:``
    *   -   **Fluid templates**
        -   Use :html:`<f:translate>` as usual

Names, paths, and patterns cannot be labels, because they are the same in every language. :bash:`cache:flush` fails if you try.
It does not check if a label exists. If one is missing in a value, the value fails with the name of the label. A missing label
anywhere else is empty.

Which Language Is Used
----------------------

*   In the backend, it is the language of the user.
*   In a content element, it is the language of the page.
*   On the command line, it is English.

This is not always the language of the content. An editor with a Danish backend can work on a German page. To write a prompt for
an AI service, use one language for the prompt and tell the service which one to answer in, with :ref:`!Language <yaml-language>`.
To choose between texts by the language of the record, use :ref:`!Switch <switch>`.

A :ref:`cache <caching>` has its own result for each translation.

Messages of Highlevel
---------------------

The messages that Highlevel shows to editors are labels too. They are in :file:`locallang.xlf` and :file:`locallang_errors.xlf`
in :file:`EXT:highlevel/Resources/Private/Language/`. You can change or translate them in
:file:`config/system/additional.php`:

..  code-block:: php

    $GLOBALS['TYPO3_CONF_VARS']['LANG']['resourceOverrides']['de']
        ['EXT:highlevel/Resources/Private/Language/locallang_errors.xlf'][]
            = 'EXT:my_extension/Resources/Private/Language/Overrides/de.highlevel_errors.xlf';

The TYPO3 log, the output of commands, and the messages of :bash:`cache:flush` are for developers and always English.
