..  include:: /Includes.rst.txt

..  _introduction:

============
Introduction
============

An integration that adds one button to a backend form normally needs TCA, an icon registration, a form engine node, an
Ajax route, a controller, and JavaScript. With Highlevel, this is the whole button:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      upperCase: !FieldButton
        field: tt_content.header
        label: 'Convert to Uppercase'
        value: !ChangeCase { value: !FieldValue, to: upper }

..  _yaml-or-php:

YAML or PHP?
------------

Both do the same. You can use them side by side in one extension.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Use
        -   When
    *   -   **YAML**
        -   You call a service, convert a value, or combine a few steps and conditions.
    *   -   **A PHP class**
        -   You need loops, complicated logic, your own error handling, or unit tests.
    *   -   **Both**
        -   You write one step in PHP and use it in YAML. See :ref:`own-values`.

A good rule is to start with YAML and switch to PHP when the YAML becomes hard to read.

How the YAML Works
------------------

Every entry below ``integrations`` has a name and a tag that says :ref:`what it is <integrations>`. Its ``value`` is where the
:ref:`values <values>` come in. They are tags as well. Each tag creates a PHP object, and the keys
below it are the arguments of its constructor:

..  code-block:: yaml

    !Crop { value: !FieldValue, maxCharacters: 50 }

Arguments can be values too, so you can put one value inside another. Everything a class needs from TYPO3, such as
the HTTP client, is added automatically.

The files are read when TYPO3 builds its cache. A misspelled key or an unknown name therefore stops
:bash:`cache:flush` with a message that explains the problem, and does not wait until somebody clicks a button.

When Not to Use Highlevel
-------------------------

*   **Content that editors write in TYPO3:** use `Content Blocks <https://docs.typo3.org/permalink/friendsoftypo3-content-blocks:start>`__.
*   **Lists with filters, search, or forms:** use Extbase.
*   **Importing data into TYPO3 records:** Highlevel shows external data, but does not store it as records.
