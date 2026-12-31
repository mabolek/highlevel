..  include:: /Includes.rst.txt

..  _integrations:

============
Integrations
============

An integration is a place in TYPO3 where a :ref:`value <values>` is used. These are the kinds:

..  list-table::
    :header-rows: 1
    :widths: 25 27 27 21

    *   -   Kind
        -   Tag in YAML
        -   Attribute in PHP
        -   The value is
    *   -   :ref:`Field button <field-buttons>`
        -   ``!FieldButton``
        -   ``#[FieldButton]``
        -   The new text of the field, or a new file
    *   -   :ref:`Field information <field-information>`
        -   ``!FieldInformation``
        -   ``#[FieldInformation]``
        -   A text to show above the field
    *   -   :ref:`Media button <media-button>`
        -   ``!MediaButton``
        -   ``#[MediaButton]``
        -   A new text for the metadata of files, or a message
    *   -   :ref:`Folder button <folder-button>`
        -   ``!FolderButton``
        -   ``#[FolderButton]``
        -   A new file, or a message
    *   -   :ref:`Record button <record-button>`
        -   ``!RecordButton``
        -   ``#[RecordButton]``
        -   A new text or file for a field of the record, or a message
    *   -   :ref:`Dashboard widget <dashboard-widgets>`
        -   ``!DashboardWidget``
        -   ``#[DashboardWidget]``
        -   A text, a number, or a list to show
    *   -   :ref:`Item content element <item-content-elements>`
        -   ``!ItemContentElement``
        -   ``#[ItemContentElement]``
        -   An array with one item
    *   -   :ref:`List content element <list-content-elements>`
        -   ``!ListContentElement``
        -   ``#[ListContentElement]``
        -   A list of items

All of them work the same way. In YAML, they are entries below ``integrations``. You name the integration, say what kind it
is, configure it, and give it a ``value``:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      upperCase: !FieldButton
        field: tt_content.header
        label: 'Convert to Uppercase'
        value: !ChangeCase { value: !FieldValue, to: upper }

In PHP, you add an attribute to a class. The attribute is the configuration, and the class is the value: its
:php:`__invoke()` method returns it.

Below ``integrations``, the tag is always a kind of integration. Everywhere else, it is a :ref:`value <values>`. The only
other top-level key is ``values``, for :ref:`named values <named-values>`.

Combine YAML and PHP
--------------------

``value`` can also be the name of a PHP class with an :php:`__invoke()` method. The class then needs no attribute:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      weather: !ItemContentElement
        label: 'Weather'
        fields:
          city: { label: 'City', type: input }
        value: MyVendor\MyExtension\Weather

Errors
------

If a value cannot be loaded, an integration never breaks the page or the form around it. The exception is in the TYPO3
log. What editors and visitors see is described with each kind.
