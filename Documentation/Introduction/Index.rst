..  include:: /Includes.rst.txt

..  _introduction:

============
Introduction
============

An integration that adds one button to a backend form normally needs TCA, an icon registration, a form engine node, an
Ajax route, a controller, and JavaScript. With Highlevel, this is the whole button:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    fieldButtons:
      upperCase:
        field: tt_content.header
        label: 'Convert to Uppercase'
        value: !StdWrap { value: !FieldValue, case: upper }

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
        -   You call a service, convert a value, or combine a few steps.
    *   -   **A PHP class**
        -   You need conditions, loops, your own error handling, or unit tests.
    *   -   **Both**
        -   You write one step in PHP and use it in YAML. See :ref:`own-values`.

A good rule is to start with YAML and switch to PHP when the YAML becomes hard to read.

How the YAML Works
------------------

The top-level keys are the kinds of :ref:`integrations <integrations>`. Each entry below them has a ``value``, and that is
where the :ref:`values <values>` come in. A tag, such as :yaml:`!RestRequest`, creates a PHP object. The keys below it
are the arguments of its constructor:

..  code-block:: yaml

    !StdWrap { value: !FieldValue, crop: '50|…|1' }

Arguments can be values too, so you can put one value inside another. Everything a class needs from TYPO3, such as
the HTTP client, is added automatically.

The files are read when TYPO3 builds its cache. A misspelled key or an unknown name therefore stops
:bash:`cache:flush` with a message that explains the problem, and does not wait until somebody clicks a button.

When Not to Use Highlevel
-------------------------

*   **Content that editors write in TYPO3:** use `Content Blocks <https://docs.typo3.org/permalink/friendsoftypo3-content-blocks:start>`__.
*   **Lists with filters, search, or forms:** use Extbase.
*   **Importing data into TYPO3 records:** Highlevel shows external data, but does not store it as records.
