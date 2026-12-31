..  include:: /Includes.rst.txt

..  _transforming:

============
Transforming
============

These values take another value and change it. Each of them does one thing. Put them in :ref:`!Steps <steps>`, and they run
in the order you write them:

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

Most of them also have a size limit. See :ref:`resize-images`.

..  _wrapping:

Wrap Values
-----------

In the last example, one value is the argument of another. Wrapped values run from the inside out. This is useful when a
request needs more than one prepared value:

..  code-block:: yaml

    value: !RestRequest
      method: POST
      url: 'https://api.example.com/search'
      headers:
        X-API-Key: !Setting { extension: my_extension, name: apiKey }
      json:
        city: !ChangeCase { value: !Input { name: city }, to: lower }
        limit: !Input { name: limit }

If you wrap more than two or three levels, :ref:`steps <steps>` or a PHP class are easier to read.
