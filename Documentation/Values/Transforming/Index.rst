..  include:: /Includes.rst.txt

..  _transforming:

============
Transforming
============

These values take another value and turn it into something else. Each of them does one thing. Put them in
:ref:`!Steps <steps>`, and they run in the order you write them:

..  code-block:: yaml

    value: !Steps
      - !StripHtml
      - !Trim
      - !IfEmpty { then: 'No title' }
      - !Crop { maxCharacters: 50 }

..  list-table::
    :header-rows: 1
    :widths: 35 65

    *   -   You want to
        -   Use
    *   -   Clean up a text
        -   :yaml:`!Trim`, :yaml:`!StripHtml`, :yaml:`!Replace`
    *   -   Count something
        -   :yaml:`!Length`
    *   -   Read or write JSON and XML
        -   :yaml:`!JsonDecode`, :yaml:`!JsonEncode`, :yaml:`!XmlDecode`, :yaml:`!XmlEncode`
    *   -   Get a part of a list or an object
        -   :yaml:`!Extract`, :yaml:`!Slice`
    *   -   Put values into a text or HTML
        -   :yaml:`!TextTemplate`, :yaml:`!FluidTemplate`
    *   -   Work with a file
        -   :yaml:`!FileContent`, :yaml:`!DataUri`, :yaml:`!SaveFile`
    *   -   Shorten a text
        -   :yaml:`!Crop`, :yaml:`!CropHtml`, :yaml:`!Substring`, :yaml:`!ListItem`
    *   -   Add something
        -   :yaml:`!Wrap`, :yaml:`!Pad`, :yaml:`!IfEmpty`
    *   -   Change letters
        -   :yaml:`!ChangeCase`
    *   -   Make an image smaller
        -   :yaml:`!ResizeImage`
    *   -   Work with numbers
        -   :yaml:`!Integer`, :yaml:`!Round`, :yaml:`!NumberFormat`, :yaml:`!Bytes`
    *   -   Work with dates
        -   :yaml:`!Date`, :yaml:`!Timestamp`
    *   -   Prepare a text for something else
        -   :yaml:`!Base64Encode`, :yaml:`!Base64Decode`, :yaml:`!HtmlSpecialChars`, :yaml:`!Nl2Br`, :yaml:`!UrlEncode`, :yaml:`!Hash`

All arguments are in the :ref:`reference <reference-transforming>`. If you know TypoScript, there is a
:ref:`comparison with stdWrap <stdwrap>`.

Encode a File
-------------

Many services expect images as Base64 text:

..  code-block:: yaml

    raw: !Base64Encode { value: !FileContent }

Others want an address that contains the image, such as ``data:image/png;base64,…``. Use :yaml:`!DataUri` for these.

Most services also have a size limit. See :ref:`resize-images`.

Values that can work with a file, such as :yaml:`!FileContent` and :yaml:`!DataUri`, use the current file if you leave ``value``
out. A file never turns into text by itself. That is what :yaml:`!FileContent` is for.

Work With Data
--------------

Requests read JSON and XML for you. If it comes from somewhere else, decode it first. This button shows the names of the first
three products in a JSON file:

..  literalinclude:: /Examples/_FirstProducts.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

To write JSON or XML, put everything below the tag:

..  code-block:: yaml

    !JsonEncode
      title: !FieldValue
      tags: [news, sport]

These two have no ``value`` argument, because ``value`` could also be a name in your data. To encode the result of another
value, use it as the step before.

..  _templates:

Use a Template
--------------

There are two kinds of templates. Both get their variables from ``value``, or from the previous step:

..  list-table::
    :header-rows: 1
    :widths: 22 39 39

    *   -
        -   !TextTemplate
        -   !FluidTemplate
    *   -   **Good for**
        -   Short texts, such as prompts for AI services
        -   HTML, and conditions and loops inside the template
    *   -   **The template is**
        -   A text in YAML or a setting
        -   A Fluid file
    *   -   **Variables**
        -   ``{title}`` and ``{event.title}``
        -   Everything that Fluid can do
    *   -   **Special characters**
        -   Stay as they are
        -   Are escaped for HTML

..  code-block:: yaml

    value: !TextTemplate
      template: 'Write a title with at most {length} characters for this text: {text}'
      value:
        length: 60
        text: !FieldValue

..  code-block:: yaml

    value: !Steps
      - !JsonRequest { url: 'https://api.example.com/event', responsePath: event }
      - !FluidTemplate { template: 'EXT:my_extension/Resources/Private/Templates/Event.fluid.html' }

If the value has names, they are the variables. Anything else, such as a text or a list, is in ``{value}``. In
:yaml:`!TextTemplate`, a name that does not exist is an error, so that you notice typing mistakes.

Partials and layouts for :yaml:`!FluidTemplate` are in :path:`Resources/Private/Partials/` and :path:`Resources/Private/Layouts/` of
the extension that the template belongs to.

..  _wrapping:

Wrap Values
-----------

In the last example, one value is the argument of another. Wrapped values run from the inside out. This is useful when a
request needs more than one prepared value:

..  code-block:: yaml

    value: !JsonRequest
      method: POST
      url: 'https://api.example.com/search'
      headers:
        X-API-Key: !Setting { extension: my_extension, name: apiKey }
      data:
        city: !ChangeCase { value: !Input { name: city }, to: lower }
        limit: !Input { name: limit }

If you wrap more than two or three levels, :ref:`steps <steps>` or a PHP class are easier to read.
