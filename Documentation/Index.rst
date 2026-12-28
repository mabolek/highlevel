..  include:: /Includes.rst.txt

..  _start:

=========
Highlevel
=========

:Extension key:
    highlevel

:Package name:
    mabolek/highlevel

:Language:
    en

:Author:
    Mathias Bolt Lesniak

:License:
    GPL-2.0-or-later

----

Highlevel lets you build a TYPO3 integration in a single file. You describe *what* you want in YAML or in one PHP
class, and Highlevel takes care of TCA, icons, Ajax routes, JavaScript, TypoScript, and caching.

..  note::
    This documentation describes a prototype for TYPO3 v14.3. Details can still change.

It creates two things:

:ref:`Field buttons <field-buttons>`
    A button next to a field in a backend form, for example to generate a text alternative for an image.

:ref:`Content elements <content-elements>`
    A content element that gets data from somewhere else, such as a REST service, and renders it with a Fluid
    template. It can show a single item or a list with single view pages.

..  toctree::
    :hidden:
    :titlesonly:

    Introduction/Index
    Installation/Index
    QuickStart/Index
    FieldButtons/Index
    ContentElements/Index
    Steps/Index
    Caching/Index
    YamlReference/Index
    PhpReference/Index
    OwnObjects/Index
    Examples/Index
    Security/Index
    Troubleshooting/Index
    Migration/Index
