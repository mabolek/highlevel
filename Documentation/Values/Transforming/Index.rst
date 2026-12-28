..  include:: /Includes.rst.txt

..  _transforming:

============
Transforming
============

These values take another value and change it.

Format a Text
-------------

:yaml:`!StdWrap` gives you the text functions of TypoScript's stdWrap, for example to remove HTML, shorten a text, or set
a default:

..  code-block:: yaml

    value: !StdWrap { value: !FieldValue, ifEmpty: 'No title', trim: true, crop: '50|…|1' }

The functions always run in the order of stdWrap. The :ref:`reference <yaml-stdwrap>` has the list.

Encode a File
-------------

Many services expect images as Base64 text:

..  code-block:: yaml

    raw: !Base64Encode { value: !FileContent }

..  _wrapping:

Wrap Values
-----------

In both examples, one value is the argument of another. Wrapped values run from the inside out. This is useful when a
request needs more than one prepared value:

..  code-block:: yaml

    value: !RestRequest
      method: POST
      url: 'https://api.example.com/search'
      headers:
        X-API-Key: !Setting { extension: my_extension, name: apiKey }
      json:
        city: !StdWrap { value: !Input { name: city }, trim: true, case: lower }
        limit: !Input { name: limit }

If you wrap more than two or three levels, :ref:`steps <steps>` or a PHP class are easier to read.
