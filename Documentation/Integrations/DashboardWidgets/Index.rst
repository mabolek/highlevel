..  include:: /Includes.rst.txt

..  _dashboard-widgets:

=================
Dashboard Widgets
=================

A dashboard widget shows a :ref:`value <values>` on the dashboard. The dashboard is a system extension that must be installed.
Without it, widgets are ignored.

..  contents::
    :local:

Show a Number or a Text
-----------------------

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      visitors: !DashboardWidget
        label: 'Visitors Today'
        value: !JsonRequest
          url: 'https://api.example.com/statistics'
          responsePath: today.visitors
          cache: { lifetime: 600 }

Numbers and texts with up to 20 characters are shown in large letters.

Show a List
-----------

If the value is a list of texts, there is nothing more to do. Most services return a list of objects. Then say where the title
and the address are:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      issues: !DashboardWidget
        label: 'Open Issues'
        height: medium
        width: medium
        value: !JsonRequest
          url: 'https://api.example.com/issues'
          cache: { lifetime: 600 }
        itemTitle: title
        itemLink: html_url

Settings
--------

With ``fields``, users can change the widget. Read what they entered with :yaml:`!Input`. Each user can add the same widget
several times with different settings:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      weather: !DashboardWidget
        label: 'Temperature'
        fields:
          city: { label: 'City', type: input, default: 'Oslo' }
          unit:
            label: 'Unit'
            type: select
            items:
              - { label: 'Celsius', value: c }
              - { label: 'Fahrenheit', value: f }
        value: !JsonRequest
          url: 'https://api.example.com/weather'
          query:
            city: !Input { name: city }
            unit: !Input { name: unit }
          responsePath: temperature
          cache: { lifetime: 600 }

A field has a ``label`` and a ``type``, and can have a ``description`` and a ``default``. The type is ``input``, ``number``,
``check``, or ``select`` with ``items``. The dashboard does not support the other types of content elements.

Your Own Template
-----------------

For everything else, use a Fluid template. The value is in ``{value}``, and the settings are in ``{input}``:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      sales: !DashboardWidget
        label: 'Sales'
        template: Sales
        value: !JsonRequest { url: 'https://api.example.com/sales', cache: { lifetime: 600 } }

..  code-block:: html
    :caption: EXT:my_extension/Resources/Private/DashboardWidgets/Sales.fluid.html

    <html xmlns:f="http://typo3.org/ns/TYPO3/CMS/Fluid/ViewHelpers" data-namespace-typo3-fluid="true">
    <f:layout name="Widget/Widget" />

    <f:section name="main">
        <p>{value.total} orders, {value.revenue} EUR</p>
    </f:section>
    </html>

Options
-------

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``label``
        -   *Required.* The title of the widget. Can be a language label.
    *   -   ``description``
        -   Shown when adding the widget
    *   -   ``icon``
        -   An icon identifier, or the path to an image file starting with ``EXT:``. Default: ``content-dashboard``
    *   -   ``group``
        -   Where the widget is when adding it: ``general``, ``systemInfo``, ``typo3``, ``news``, ``documentation``, ``content``, or your own group. Default: ``general``
    *   -   ``height``, ``width``
        -   ``small``, ``medium``, or ``large``. Default: ``small``
    *   -   ``fields``
        -   The settings
    *   -   ``itemTitle``
        -   For a list of objects: the key with the title
    *   -   ``itemLink``
        -   For a list of objects: the key with the address. Only addresses with ``http`` or ``https`` become links.
    *   -   ``template``
        -   The name of a Fluid template in :path:`Resources/Private/DashboardWidgets/`. Cannot be combined with ``itemTitle``.
    *   -   ``value``
        -   *Required.* A :ref:`value <values>`, or the name of a PHP class with an :php:`__invoke()` method.

In PHP
------

The :php:`__invoke()` method returns a string, a number, or an array. It can have a :php:`DashboardWidgetContext` parameter to
read the settings:

..  literalinclude:: /Examples/_DiskSpace.php
    :language: php
    :caption: EXT:my_extension/Classes/DiskSpace.php

Loading and Errors
------------------

The dashboard loads each widget separately, so a slow service only holds up its own widget. If something goes wrong, the
message is in the widget, and the full exception is in the TYPO3 log. The rules for messages are the same as
:ref:`for buttons <button-errors>`.

..  warning::
    The value is loaded for each user, every time the dashboard is opened. Use a :ref:`cache <caching>`.

Who Can See It
--------------

Administrators can add every widget. For all others, allow it in the backend user group under "Allowed dashboard widgets".
