..  include:: /Includes.rst.txt

..  _integrations:

============
Integrations
============

An integration is a place in TYPO3 where a :ref:`value <values>` is used. There are three kinds:

..  list-table::
    :header-rows: 1
    :widths: 25 25 25 25

    *   -   Kind
        -   Key in YAML
        -   Attribute in PHP
        -   The value is
    *   -   :ref:`Field button <field-buttons>`
        -   ``fieldButtons``
        -   ``#[FieldButton]``
        -   The new text of the field
    *   -   :ref:`Item content element <item-content-elements>`
        -   ``itemContentElements``
        -   ``#[ItemContentElement]``
        -   An array with one item
    *   -   :ref:`List content element <list-content-elements>`
        -   ``listContentElements``
        -   ``#[ListContentElement]``
        -   A list of items

All of them work the same way. In YAML, you name the integration, configure it, and give it a ``value``:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    fieldButtons:
      upperCase:
        field: tt_content.header
        label: 'Convert to Uppercase'
        value: !StdWrap { value: !FieldValue, case: upper }

In PHP, you add an attribute to a class. The attribute is the configuration, and the class is the value: its
:php:`__invoke()` method returns it.

Combine YAML and PHP
--------------------

``value`` can also be the name of a PHP class with an :php:`__invoke()` method. The class then needs no attribute:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    itemContentElements:
      weather:
        label: 'Weather'
        fields:
          city: { label: 'City', type: input }
        value: MyVendor\MyExtension\Weather

Errors
------

If a value cannot be loaded, an integration never breaks the page or the form around it. The exception is in the TYPO3
log. What editors and visitors see is described with each kind.
