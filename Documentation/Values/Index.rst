..  include:: /Includes.rst.txt

..  _values:

======
Values
======

A value is what an :ref:`integration <integrations>` works with. In YAML, a value is a tag such as :yaml:`!JsonRequest`.
Values can contain other values, so you can build what you need from small parts. There are four groups:

..  list-table::
    :header-rows: 1
    :widths: 20 30 50

    *   -   Group
        -   What it does
        -   Values
    *   -   :ref:`Sources <sources>`
        -   Get something from somewhere
        -   ``!JsonRequest``, ``!XmlRequest``, ``!HttpRequest``, ``!FieldValue``, ``!RecordField``, ``!File``, ``!Input``, ``!Setting``, ``!Translatable``, ``!Language``, ``!ItemId``, ``!PageNumber``, ``!PageOffset``, ``!ItemsPerPage``
    *   -   :ref:`Transforming <transforming>`
        -   Change a value
        -   ``!Trim``, ``!Crop``, ``!Replace``, ``!ChangeCase``, ``!Date``, ``!IfEmpty``, ``!JsonDecode``, ``!FileContent``, and more
    *   -   :ref:`Conditions <conditions>`
        -   Answer a question with yes or no
        -   ``!IsEmpty``, ``!IsEqual``, ``!IsGreater``, ``!IsLess``, ``!IsOneOf``, ``!Contains``, ``!Matches``, ``!Not``, ``!All``, ``!Any``
    *   -   Flow
        -   Decide what runs, and when
        -   ``!Steps`` and ``!Previous`` for :ref:`several steps <steps>`, ``!If``, ``!Switch``, ``!StopQuietly``, and ``!StopWithError`` for :ref:`conditions <conditions>`, ``!Cache`` for :ref:`caching <caching>`

This button uses one of each. It gets the value of the field, changes it, and does so in steps:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      tidyUp: !FieldButton
        field: tt_content.header
        label: 'Tidy Up'
        value: !Steps
          - !FieldValue
          - !StripHtml
          - !Trim

Most values in the groups "Transforming" and "Conditions" need another value to work with. All others give you a value without needing one.

All arguments are in the :ref:`yaml-reference`. If you need the same value more than once, give it
:ref:`a name <named-values>`. If something is missing, write :ref:`your own value <own-values>`.
