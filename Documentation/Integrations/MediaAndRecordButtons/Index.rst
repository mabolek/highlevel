..  include:: /Includes.rst.txt

..  _media-and-record-buttons:

========================
Media and Record Buttons
========================

These buttons belong to a file, a folder, a page, or another record. A button fills a field with a :ref:`value <values>` and saves
it right away, creates a file, or shows the value as a message.

You configure each button once. It is then in the list, in front of the button for deleting, and in the context menu.

..  contents::
    :local:

..  _media-button:

Files and Folders
-----------------

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      describe: !MediaButton
        label: 'Describe Images'
        field: alternative
        fileExtensions: [jpg, png]
        value: !Steps
          - !FileContent
          - !Base64Encode
          - !JsonRequest
            method: POST
            url: 'https://api.example.com/describe'
            json: { image: !Previous }
            responsePath: text

You find the button in the Media module:

*   In the list view, in the row of each file and folder
*   In the context menu of files and folders, also in the folder tree and in the tiles view

On a file, it is used for this file. On a folder, it is used for all files in it, including subfolders. To leave out the
subfolders, add :yaml:`recursive: false`.

``field`` is a field of the metadata in the default language.

..  _folder-button:

Something New in a Folder
-------------------------

:yaml:`!MediaButton` works with files that exist. :yaml:`!FolderButton` works with the folder itself, for example to put a
new file in it:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      mapImage: !FolderButton
        label: 'Add Map'
        fields:
          city: { label: 'City', type: input, required: true }
        value: !SaveFile
          name: !Input { name: city }
          value: !HttpRequest
            url: !Wrap
              before: 'https://maps.example.com/image?city='
              value: !UrlEncode { value: !Input { name: city } }

It is in the row of each folder, and in the context menu of folders, also in the folder tree. The value is used once and not for
every file. Only editors who can add files to the folder see the button. See :ref:`files-and-images` for :yaml:`!SaveFile`.

..  _record-button:

Pages and Other Records
-----------------------

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      upperCase: !RecordButton
        table: tt_content
        label: 'Convert to Uppercase'
        field: header
        confirm: false
        value: !ChangeCase { value: !FieldValue, to: upper }

You find the button in the Records module and in every context menu of such a record, for example in the Layout module. For
pages, this includes the page tree:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      shortTitles: !RecordButton
        table: pages
        label: 'Fill Navigation Titles'
        field: nav_title
        recursive: true
        value: !Crop { value: !RecordField { name: title }, maxCharacters: 20 }

With :yaml:`recursive: true`, the button is also used for all subpages. This only works for ``pages``.

Options
-------

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``label``
        -   *Required.* Can be a language label. For files and folders, choose one that fits both.
    *   -   ``table``
        -   *Required* for :yaml:`!RecordButton`. One table or a list. Files and folders do not need it.
    *   -   ``fields``
        -   What to ask the editor first. See :ref:`button-fields`.
    *   -   ``field``
        -   The field to fill, without the table. If you leave it out, nothing is saved. See :ref:`button-message`.
    *   -   ``icon``
        -   An icon identifier, or the path to an image file starting with ``EXT:``. Default: ``actions-bolt``
    *   -   ``confirm``
        -   Whether the editor is asked before an existing text is replaced. Default: ``true``
    *   -   ``fileExtensions``
        -   Only for :yaml:`!MediaButton`: the files the button works with, such as :yaml:`[jpg, png]`. Default: all files
    *   -   ``recursive``
        -   Whether subfolders or subpages are included. Default: ``true`` for folders and ``false`` for pages
    *   -   ``value``
        -   *Required.* A :ref:`value <values>` that returns the new text, or the name of a PHP class with an :php:`__invoke()` method.

:yaml:`!FolderButton` only has ``label``, ``icon``, ``fields``, and ``value``.

In PHP
------

Use :php:`#[MediaButton]`, :php:`#[FolderButton]`, or :php:`#[RecordButton]` on a class with an :php:`__invoke()` method
that returns a string, a number, or a :ref:`file <files-in-php>`. For a folder button, the parameter is a
:php:`FolderContext`. For the others, the parameters are the same as :ref:`for field buttons <button-parameters>`:

..  literalinclude:: /Examples/_CountWords.php
    :language: php
    :caption: EXT:my_extension/Classes/CountWords.php

..  _button-message:

Show a Message Instead
----------------------

Without ``field``, the editor sees the value as a message, and the record stays as it is. Use this for information, or to
start something in another system:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      clearCdn: !RecordButton
        table: pages
        label: 'Clear CDN Cache'
        value: !JsonRequest
          method: POST
          url: 'https://cdn.example.com/purge'
          json: { page: !RecordField { name: slug } }
          responsePath: message

Many Records
------------

If the button is used for more than one record, the editor first sees how many there are and how many already have a text. The
choice is then between all of them and only those without a text. Nothing is sent to a service before that.

The records are used one after the other, and each text is saved right away. The editor sees the progress and can stop at any
time. After 10 errors in a row, it stops by itself, because the service is probably down.

..  important::
    The browser controls the process, so the window must stay open. For thousands of records, use a
    :ref:`field button on the command line <button-command>`.

Permissions
-----------

Editors only see a button if they may edit the record and the field. For files, this includes the file mount. Files and
subpages they cannot edit are left out. Highlevel checks this again on the server for each record.

To hide a button from context menus, use its name in user TSconfig. The name is ``highlevel-``, the extension key, and the name
from the YAML file in lowercase:

..  code-block:: typoscript

    options.contextMenu.table.sys_file.tree.disableItems := addToList(highlevel-my_extension-describe)
    options.contextMenu.table.pages.tree.disableItems := addToList(highlevel-my_extension-shorttitles)
