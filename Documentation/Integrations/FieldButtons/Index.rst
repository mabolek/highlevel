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
    *   -   ``value``
        -   *Required.* A :ref:`value <values>` that returns the new value, or the name of a PHP class with an :php:`__invoke()` method.

The name of the button, here ``generateAltText``, must be unique within your extension.

In PHP
------

Add the :php:`#[FieldButton]` attribute to a class with an :php:`__invoke()` method that returns a string:

..  literalinclude:: /Examples/_GenerateAltText.php
    :language: php
    :caption: EXT:my_extension/Classes/GenerateAltText.php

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
because the connection to the file is not stored yet. The editor then sees "Save the record before using this button."

Errors
------

If something goes wrong, the field keeps its value, and the editor sees a notification with the message of the
exception. The full exception is in the TYPO3 log. In a PHP class, throw an exception with a message that helps the
editor. Errors in the code and messages of HTTP clients are not shown, because they can contain addresses and keys.

Permissions
-----------

Editors can only use a button if they may edit the table, the field, and the page of the record. For files, they also
need read access. Highlevel checks this on the server for every click.
