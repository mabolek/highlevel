..  include:: /Includes.rst.txt

..  _steps:

=====
Steps
=====

:yaml:`!Steps` runs values from top to bottom. The result of the last one is the result of all:

..  code-block:: yaml

    value: !Steps
      - !FileContent
      - !Base64Encode
      - !JsonRequest
        method: POST
        url: 'https://alttext.ai/api/v1/images'
        data:
          image:
            raw: !Previous
        responsePath: alt_text
      - !Crop { maxCharacters: 125 }

*   :yaml:`!Previous` is the result of the step before.
*   All values for :ref:`transforming <transforming>` use the previous result if you leave ``value`` out.
*   In the first step, they use the current value of the field. In a content element, it is empty. Values that can work with
    a file, such as :yaml:`!FileContent`, start with the current file instead.
*   Every step must use the result of the step before, or :bash:`cache:flush` fails. This prevents work that nobody
    sees. Checks are an exception, see :ref:`check-step`.
*   If the step before returned a list or an object, :yaml:`!Extract { path: data.id }` gets one part of it.
*   Every step must be able to work with the result of the step before. For example, :yaml:`!Trim` cannot work with a list. If this
    is already clear from the configuration, :bash:`cache:flush` fails.
*   Only the step directly before is available. If you need an earlier result, use :ref:`wrapping <wrapping>` or a PHP class.

:yaml:`!Cache` can be a step of its own. See :ref:`cache-step`.

Steps or Wrapping?
------------------

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Use
        -   For
    *   -   **Steps**
        -   A sequence, where each step works with the result of the one before
    *   -   :ref:`Wrapping <wrapping>`
        -   A small conversion inside an argument, or several values in one request
    *   -   :ref:`Conditions <conditions>`
        -   Doing something only sometimes, or stopping early
    *   -   **A PHP class**
        -   Loops, or combining several earlier results

You can mix them.
