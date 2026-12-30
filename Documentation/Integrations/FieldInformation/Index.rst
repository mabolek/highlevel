..  include:: /Includes.rst.txt

..  _field-information:

=================
Field Information
=================

Field information shows a text above a field in a backend form, such as the number of characters or what a service knows about
the text. It never changes the field.

..  contents::
    :local:

In YAML
-------

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      titleLength: !FieldInformation
        field: [pages.title, pages.seo_title]
        label: 'Characters'
        value: !Length { value: !FieldValue }

The editor sees "Characters: 24" between the name of the field and the input.

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``field``
        -   *Required.* One target, a list of targets, or a :yaml:`!Setting`, as for :ref:`buttons <button-targets>`.
    *   -   ``label``
        -   *Required.* What the text is about. Can be a language label.
    *   -   ``fileExtensions``
        -   For ``sys_file_metadata`` and ``sys_file_reference``: the files for which it is shown, such as :yaml:`[jpg, png]`. Default: all files
    *   -   ``value``
        -   *Required.* A :ref:`value <values>` that returns the text, or the name of a PHP class with an :php:`__invoke()` method.

Different from buttons, field information also works for read-only and rich text fields. An asterisk in ``field`` does not
include them, so name them. The value of a rich text field is HTML:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      textLength: !FieldInformation
        field: tt_content.bodytext
        label: 'Characters'
        value: !Steps
          - !StripHtml
          - !Length

In PHP
------

Add the :php:`#[FieldInformation]` attribute to a class with an :php:`__invoke()` method that returns a string or a number.
The parameters are the same as :ref:`for buttons <button-parameters>`:

..  literalinclude:: /Examples/_WordCount.php
    :language: php
    :caption: EXT:my_extension/Classes/WordCount.php

When the Text Is Loaded
-----------------------

The form opens right away and shows "…" until the text is there, so a slow service does not hold up the editor.

The text is loaded again when the editor changes the field and leaves it, and after a button has changed it. In a rich text
field, this already happens during a break in typing.

..  warning::
    The value is loaded every time somebody opens the form, not only on a click. Use a :ref:`cache <caching>` for everything
    that is slow or costs money.

Empty Texts and HTML
--------------------

If the value is empty, nothing is shown, not even the label. You can use this in a PHP class to only show a text if there is
something to say, such as "Too long for search results".

The text is always shown as it is. HTML in it has no effect.

Errors and Permissions
----------------------

If something goes wrong, the message is shown in the same place in red. The rules for messages are the same as
:ref:`for buttons <button-errors>`, and the full exception is in the TYPO3 log. The editor can go on working.

The text is only loaded if the editor may edit the table, the field, and the page of the record. For files, read access is
needed as well.
