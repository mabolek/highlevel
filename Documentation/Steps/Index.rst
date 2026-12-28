..  include:: /Includes.rst.txt

..  _steps:

==================
Steps and Wrapping
==================

There are two ways to combine objects in YAML.

Steps
-----

:yaml:`!Steps` runs objects from top to bottom. The result of the last one is the result of all:

..  code-block:: yaml

    action: !Steps
      - !FileContent
      - !Base64Encode
      - !RestRequest
        method: POST
        url: 'https://alttext.ai/api/v1/images'
        json:
          image:
            raw: !Previous
        responsePath: alt_text
      - !StdWrap { crop: '125|…|1' }

*   :yaml:`!Previous` is the result of the step before.
*   Objects with a ``value``, such as :yaml:`!Base64Encode` and :yaml:`!StdWrap`, use the previous result if you leave
    ``value`` out.
*   In the first step, :yaml:`!Previous` is the current value of the field. In a content element, it is empty.
*   Every step must use the result of the step before, or :bash:`cache:flush` fails. This prevents work that nobody
    sees.
*   Only the step directly before is available. If you need an earlier result, use wrapping or a PHP class.

:yaml:`!Cache` can be a step of its own. See :ref:`cache-step`.

Wrapping
--------

An object can also be the argument of another one:

..  code-block:: yaml

    raw: !Base64Encode { value: !FileContent }

Wrapped objects run from the inside out. This is useful when a request needs more than one prepared value:

..  code-block:: yaml

    data: !RestRequest
      method: POST
      url: 'https://api.example.com/search'
      headers:
        X-API-Key: !Setting { extension: my_extension, name: apiKey }
      json:
        city: !StdWrap { value: !Input { name: city }, trim: true, case: lower }
        limit: !Input { name: limit }

Which One to Use
----------------

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Use
        -   For
    *   -   **Steps**
        -   A sequence, where each step works with the result of the one before
    *   -   **Wrapping**
        -   A small conversion inside an argument, or several values in one request
    *   -   **A PHP class**
        -   Conditions, loops, or combining several earlier results

You can mix them. If you wrap more than two or three levels, steps or a PHP class are easier to read.
