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

Highlevel has two building blocks:

:ref:`Integrations <integrations>`
    *Where* something appears in TYPO3: a :ref:`button next to a backend field <field-buttons>`, or a content element that
    shows :ref:`one item <item-content-elements>` or :ref:`a list <list-content-elements>`.

:ref:`Values <values>`
    *What* appears there: the response of a service, an extension setting, or the content of a file, formatted,
    combined, and cached as you need it. Most values work in all integrations.

..  toctree::
    :caption: Getting Started
    :hidden:
    :titlesonly:

    Introduction/Index
    Installation/Index
    QuickStart/Index

..  toctree::
    :caption: Integrations
    :hidden:
    :titlesonly:

    Overview <Integrations/Index>
    Integrations/FieldButtons/Index
    Integrations/FieldInformation/Index
    Integrations/MediaAndRecordButtons/Index
    Integrations/DashboardWidgets/Index
    Integrations/ContentElements/Index
    Integrations/ItemContentElements/Index
    Integrations/ListContentElements/Index
    Integrations/Localization/Index

..  toctree::
    :caption: Values
    :hidden:
    :titlesonly:

    Overview <Values/Index>
    Values/Sources/Index
    Values/Transforming/Index
    Values/Files/Index
    Values/Steps/Index
    Values/Conditions/Index
    Values/Caching/Index
    Values/NamedValues/Index
    Values/OwnValues/Index

..  toctree::
    :caption: Reference and Help
    :hidden:
    :titlesonly:

    YamlReference/Index
    PhpReference/Index
    Examples/Index
    Security/Index
    Troubleshooting/Index
