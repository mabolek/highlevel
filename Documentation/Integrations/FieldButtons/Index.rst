..  include:: /Includes.rst.txt

..  _field-buttons:

=============
Field Buttons
=============

A field button changes the value of a field in a backend form. The editor sees the new value right away and decides
whether to save it.

..  contents::
    :local:

In YAML
-------
..  literalinclude:: /Examples/_AltText.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``field``
        -   *Required.* One target, a list of targets, or a :yaml:`!Setting`. See :ref:`button-targets`.
    *   -   ``label``
        -   *Required.* Text shown when hovering over the button. Can be a language label.
    *   -   ``icon``
        -   An icon identifier, or the path to an image file starting with ``EXT:``. Default: ``actions-bolt``
    *   -   ``confirm``
        -   Whether the editor is asked before an existing text is replaced. Default: ``true``. See :ref:`button-confirm`.
    *   -   ``fileExtensions``
        -   For buttons in ``sys_file_metadata`` and ``sys_file_reference``: the files the button works with, such as :yaml:`[jpg, png]`. It is not shown for others. Default: all files
    *   -   ``fields``
        -   What to ask the editor first. See :ref:`button-fields`.
    *   -   ``value``
        -   *Required.* A :ref:`value <values>` that returns the new value, or the name of a PHP class with an :php:`__invoke()` method.

The name of the button, here ``generateAltText``, must be unique within your extension.

In PHP
------

Add the :php:`#[FieldButton]` attribute to a class with an :php:`__invoke()` method that returns a string:

..  literalinclude:: /Examples/_GenerateAltText.php
    :language: php
    :caption: EXT:my_extension/Classes/GenerateAltText.php

..  _button-parameters:

Highlevel looks at the types of the :php:`__invoke()` parameters to decide what to pass on:

..  list-table::
    :header-rows: 1
    :widths: 45 55

    *   -   Type
        -   What you get
    *   -   ``string``
        -   The current value of the field, including changes that have not been saved
    *   -   ``TYPO3\CMS\Core\Resource\File``
        -   The file that belongs to a ``sys_file_metadata`` or ``sys_file_reference`` record
    *   -   ``Mabolek\Highlevel\Context\FieldContext``
        -   Table, field, UID, value, and the saved record. See :ref:`contexts`.

You can combine them, for example :php:`__invoke(string $value, File $file)`.

The constructor can use dependency injection as usual. :php:`#[ExtensionSetting]` gets one value from the
:ref:`extension settings <settings>`.

You can use the attribute more than once on the same class, for example with different labels for different fields.

..  _button-targets:

Target Fields
-------------

A target is a table name and a field name with a dot in between:

..  code-block:: yaml

    # One field
    field: tt_content.header

    # Several fields
    field: [tt_content.header, pages.title]

    # All matching fields
    field: '*.title'

An asterisk can replace the table or the field. It then only matches plain text fields (``input`` and ``text``) that
can be edited. Fields that do not exist are ignored, so you can name fields of extensions that might not be installed.

..  warning::
    :yaml:`'*.title'` also matches backend groups, file mounts, and more. Name the fields if you can.

Buttons are never shown next to read-only and rich text fields.

Fields for files, such as ``tt_content.image``, also work if you name them. The button is then next to the buttons for adding
files, and its value must be a file. See :ref:`files-and-images`.

Let Administrators Choose the Fields
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

The list of fields can come from an extension setting:

..  code-block:: text
    :caption: EXT:my_extension/ext_conf_template.txt

    # cat=basic; type=string; label=Fields: Comma-separated list of "table.field". "*" can replace either.
    fields = tt_content.header, pages.title

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      upperCase: !FieldButton
        field: !Setting { extension: my_extension, name: fields }
        label: 'Convert to Uppercase'
        value: !ChangeCase { value: !FieldValue, to: upper }

In PHP, write :php:`#[FieldButton(new ExtensionSetting('my_extension', 'fields'), label: '…')]`.

..  _button-fields:

Ask the Editor First
--------------------

With ``fields``, the button opens a small form, and :yaml:`!Input` gets what was entered:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      suggestTitle: !FieldButton
        field: pages.title
        label: 'Suggest a Title'
        fields:
          topic:
            label: 'What is the page about?'
            type: text
            required: true
          style:
            label: 'Style'
            type: select
            items:
              - { label: 'Factual', value: factual }
              - { label: 'Playful', value: playful }
        value: !JsonRequest
          method: POST
          url: 'https://api.example.com/titles'
          data:
            topic: !Input { name: topic }
            style: !Input { name: style }
          responsePath: title

Media, folder, and record buttons have the same option. If one of them is used for many files or records, the editor is
only asked once.

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``label``
        -   *Required.* Can be a language label.
    *   -   ``type``
        -   *Required.* ``input`` for one line, ``text`` for several, ``number`` for whole numbers, ``check``, or ``select``
    *   -   ``items``
        -   *Required* for ``select``. A list with a ``label`` and a ``value`` for each option
    *   -   ``default``
        -   What is there before the editor changes it
    *   -   ``required``
        -   ``true`` if the editor must fill in the field. Default: ``false``
    *   -   ``description``
        -   A text below the label

Buttons with ``fields`` cannot be used on the command line, because nobody is there to answer.

..  _button-confirm:

Replace Existing Text
---------------------

If the field already has a text, the editor sees the current and the new text and decides which one to keep. Nothing is
asked if the field is empty or the text stays the same.

This is in the way if a button only formats what is already there. Turn it off with :yaml:`confirm: false`, or
:php:`confirm: false` in the attribute.

New Records
-----------

A button that works with text can be used in a record that has not been saved. A button that needs a file cannot,
because the connection to the file is not stored yet. The editor then sees "Save the record first."

..  _button-errors:

Errors
------

If something goes wrong, the field keeps its value, and the editor sees a notification with the message of the
exception. The full exception is in the TYPO3 log. In a PHP class, throw an exception with a message that helps the
editor. It can also be a :ref:`label <localization>`. Errors in the code and messages of HTTP clients are not shown, because they can contain addresses and keys.

You can also :ref:`stop on purpose <stop>`, with a message or without an error.

Permissions
-----------

Editors can only use a button if they may edit the record and the field. For files, this includes the file mount. Highlevel checks this on the server for every click.

..  _button-command:

Use a Button for Many Records
-----------------------------

A button can also fill a field in many records from the command line, for example to describe all existing images. First,
find the button and its fields:

..  code-block:: bash

    ddev typo3 highlevel:button:list

Then see which records it would be used for. This does not contact the service and changes nothing:

..  code-block:: bash

    ddev typo3 highlevel:button:run highlevel-my_extension-generatealttext sys_file_metadata.alternative --dry-run

Leave out ``--dry-run`` to start. The texts are saved as if an editor had done it, including the history. Each one is saved
right away, so nothing is lost if you stop the command.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Option
        -   Description
    *   -   ``--dry-run``
        -   Only show the records
    *   -   ``--limit``
        -   How often the button is used at most. This protects you from a high bill if a service costs money. ``0`` for no limit. Default: ``50``
    *   -   ``--language``
        -   The ID of a language, or ``all``. Default: ``0`` for the default language
    *   -   ``--after``
        -   Only records with a higher UID. The command tells you where to continue.
    *   -   ``--overwrite``
        -   Also use fields that already have a text. You are asked first.

By default, only empty fields are filled. A button that changes the current text therefore needs ``--overwrite``.

Only records in which an editor would see the button are used. Deleted records, missing files, files with other
extensions, and versions in workspaces are left out. Display conditions of fields (``displayCond``) are not checked. Fields
for files cannot be filled from the command line.

If something goes wrong with a record, the command shows the reason and goes on with the next one. After 10 errors in a row,
it stops, because the service is probably down.

..  warning::
    Think about the language of the texts. Without :yaml:`!Language`, most services answer in English, also for a
    translation. And an empty field in ``sys_file_reference`` normally means that the text of the file is used, so fill
    ``sys_file_metadata`` instead.

To describe new images every night, create a task of the type "Execute console commands" in the TYPO3 Scheduler and select
``highlevel:button:run``.
