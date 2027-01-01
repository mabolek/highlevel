..  include:: /Includes.rst.txt

..  _conditions:

==========
Conditions
==========

With conditions, a value can depend on something else, and you can stop before anything happens. For example, this button
does not ask the service if the image already has a text alternative:

..  code-block:: yaml

    value: !Steps
      - !If
        condition: !Not { value: !IsEmpty { value: !FieldValue } }
        then: !StopQuietly
      - !FileContent
      - !Base64Encode
      - !JsonRequest
        method: POST
        url: 'https://alttext.ai/api/v1/images'
        data:
          image:
            raw: !Previous
        responsePath: alt_text


..  contents::
    :local:

..  _if:

If, Else If, and Else
---------------------

:yaml:`!If` uses the value of the first ``condition`` that is true. ``elseIf`` is a list, so you can have as many as you need:

..  code-block:: yaml

    value: !If
      condition: !IsEmpty { value: !RecordField { name: subheader } }
      then: !RecordField { name: header }
      elseIf:
        - condition: !IsGreater
            value: !Length { value: !RecordField { name: subheader } }
            than: 100
          then: !Crop { value: !RecordField { name: subheader }, maxCharacters: 100 }
        - condition: !Contains { value: !RecordField { name: subheader }, search: '<' }
          then: !StripHtml { value: !RecordField { name: subheader } }
      else: !RecordField { name: subheader }

Only the conditions up to the first true one and its value are loaded. A request in any other branch is never sent.

``then`` and ``else`` can be any value, also :ref:`!Steps <steps>` or another :yaml:`!If`, or plain text. Inside of steps, you can
leave ``else`` out. The result of the step before then stays as it is. Anywhere else, there is no such result, so ``else`` is
required.

If you only need something else when a text is empty, :ref:`!IfEmpty <yaml-ifempty>` is shorter.

..  _switch:

Switch and Case
---------------

:yaml:`!Switch` compares one value with many texts:

..  code-block:: yaml

    value: !Switch
      value: !Language
      cases:
        de: 'Mehr erfahren'
        fr: 'En savoir plus'
      default: 'Read More'

The text must be exactly the same, including uppercase and lowercase letters. Only the matching case is loaded. Unlike in PHP,
a case never continues with the next one, so there is no ``break``.

In steps, you can leave ``value`` out to use the previous result, and ``default`` to keep it.

..  _condition-values:

What Can Be a Condition
-----------------------

These values are made for conditions. In steps, they check the previous result if you leave ``value`` out:

..  list-table::
    :header-rows: 1
    :widths: 30 70

    *   -   Value
        -   True if
    *   -   :ref:`!IsEmpty <yaml-isempty>`
        -   there is no text or no item in a list
    *   -   :ref:`!IsEqual <yaml-isequal>`
        -   two texts are the same
    *   -   :ref:`!IsGreater <yaml-isgreater>`
        -   a number is higher than another one
    *   -   :ref:`!IsLess <yaml-isless>`
        -   a number is lower than another one
    *   -   :ref:`!IsOneOf <yaml-isoneof>`
        -   a text is in a list of texts
    *   -   :ref:`!Contains <yaml-contains>`
        -   a text contains another one, or a list has an item
    *   -   :ref:`!Matches <yaml-matches>`
        -   a regular expression finds something
    *   -   :ref:`!Not <yaml-not>`
        -   a condition is not true
    *   -   :ref:`!All <yaml-all>`
        -   all conditions in a list are true
    *   -   :ref:`!Any <yaml-any>`
        -   at least one condition in a list is true

Every other value can be a condition too. An empty text, an empty list, and the number 0 are not true, and everything else is.
This is convenient for check boxes and settings:

..  code-block:: yaml

    condition: !All
      - !Setting { extension: my_extension, name: keepExistingText }
      - !Not { value: !IsEmpty { value: !FieldValue } }


..  _stop:

Stop Early
----------

Two values end everything, including the steps around them. No field is changed, and nothing is written to the TYPO3 log:

*   :yaml:`!StopQuietly` if there is nothing to do, and that is fine.
*   :yaml:`!StopWithError { message: 'The image is too small.' }` if somebody has to know about it. The message can be a label
    that starts with ``LLL:``, or another value, such as :ref:`!TextTemplate <yaml-texttemplate>`.

..  list-table::
    :header-rows: 1
    :widths: 24 36 40

    *   -   Where
        -   !StopQuietly
        -   !StopWithError
    *   -   Button for one field or record
        -   Says that there is nothing to do
        -   Shows the message as an error
    *   -   Button for many records
        -   Counts the record as unchanged, and goes on
        -   Counts the record as failed, shows the message, and goes on. Stops after 10 errors in a row.
    *   -   Field information
        -   Is hidden
        -   Shows the message in red
    *   -   Dashboard widget
        -   Says that there is nothing to show
        -   Shows the message as an error
    *   -   Content element
        -   Is left out of the page
        -   ``{error}`` is ``true``, and the message is in ``{errorMessage}``

What earlier steps did stays done. For example, a file from :yaml:`!SaveFile` is not deleted, so put checks first.

A :ref:`cache <caching>` does not remember that a value stopped. It also never uses older data instead, even with ``stale``.

In a PHP class, throw a :php:`StopQuietlyException` or a :php:`StopWithErrorException` from
:php:`Mabolek\Highlevel\Value\Flow`.

..  _check-step:

Checks Between Steps
--------------------

If all an :yaml:`!If` or :yaml:`!Switch` does is stop or go on, it is a check and does not count as a step. The steps after it work as
if it was not there:

..  code-block:: yaml

    value: !Steps
      - !If
        condition: !IsEmpty { value: !RecordField { name: title } }
        then: !StopWithError { message: 'Please enter a title first.' }
      # Still the first step, so it starts with the file
      - !FileContent
      - !If
        condition: !IsEmpty
        then: !StopWithError { message: 'The file is empty.' }
      # Gets the result of !FileContent
      - !Crop { maxCharacters: 1000 }
