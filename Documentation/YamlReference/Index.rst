..  include:: /Includes.rst.txt

..  _yaml-reference:

==============
YAML Reference
==============

All values that you can use in :file:`Configuration/Highlevel.yaml`. Other extensions can add more, see
:ref:`own-values`.

..  contents::
    :local:

..  _reference-sources:

Sources
-------

..  list-table::
    :header-rows: 1
    :widths: 24 30 14 20 12

    *   -   Value
        -   Result
        -   Fields and buttons
        -   Content elements
        -   Widgets
    *   -   :ref:`!FieldValue <yaml-fieldvalue>`
        -   The value of the field
        -   ✓
        -
        -
    *   -   :ref:`!File <yaml-file>`
        -   The file itself
        -   ✓
        -
        -
    *   -   :ref:`!HttpRequest <yaml-httprequest>`
        -   A response as it is
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!Input <yaml-input>`
        -   What the editor entered
        -   Buttons with ``fields``
        -   ✓
        -   ✓
    *   -   :ref:`!ItemId <yaml-itemid>`
        -   The identifier of the item
        -
        -   Only in ``singleView.value``
        -
    *   -   :ref:`!ItemsPerPage <yaml-pagination>`
        -   The number of items per page
        -
        -   With ``pagination``
        -
    *   -   :ref:`!PageNumber <yaml-pagination>`
        -   The current page of a list
        -
        -   With ``pagination``
        -
    *   -   :ref:`!PageOffset <yaml-pagination>`
        -   The number of items to skip
        -
        -   With ``pagination``
        -
    *   -   :ref:`!JsonRequest <yaml-jsonrequest>`
        -   A response in JSON
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!Language <yaml-language>`
        -   The language of the page or record
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!RecordField <yaml-recordfield>`
        -   Another field of the record
        -   ✓
        -   ✓
        -
    *   -   :ref:`!Setting <yaml-setting>`
        -   An extension setting
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!Translatable <yaml-translatable>`
        -   A text from a language file
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!XmlRequest <yaml-xmlrequest>`
        -   A response in XML
        -   ✓
        -   ✓
        -   ✓

..  _yaml-fieldvalue:

!FieldValue
~~~~~~~~~~~

The current value of the field. In a form, this includes changes that have not been saved. For a media or record button, it is
the saved value, or empty if the button has no ``field``. No arguments.

..  _yaml-file:

!File
~~~~~

The file that belongs to the record. It works for ``sys_file_metadata`` and ``sys_file_reference``, and therefore also for
files and folders in the Media module. No arguments.

This is the file itself, not its content. You rarely have to write it, because values that can work with a file use it by
default.

..  _yaml-input:

!Input
~~~~~~

What the editor entered in a field of the content element or in the :ref:`form of a button <button-fields>`, or the user in the
settings of a dashboard widget.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``name``
        -   *Required.* The key of the field in ``fields``


..  _yaml-itemid:

!ItemId
~~~~~~~

The identifier of the item that a single view page shows. No arguments.

..  _yaml-language:

!Language
~~~~~~~~~

The language of the page in a content element, and the language of the record everywhere else, for example ``en``. It
comes from the ``locale`` in the site configuration. For a dashboard widget or a folder button, it is the language of the user.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``withRegion``
        -   ``true`` for ``en-US`` instead of ``en``, if the ``locale`` has a region. Default: ``false``

File metadata belongs to all sites. If your sites use different languages for the same language ID, Highlevel cannot know
which one is right, and the button shows an error.

..  _yaml-pagination:

!ItemsPerPage, !PageNumber, and !PageOffset
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

For services that split a list into pages themselves. See :ref:`pagination`.

*   :yaml:`!ItemsPerPage`: the number of items per page
*   :yaml:`!PageOffset`: the number of items on all pages before the current one
*   :yaml:`!PageNumber`: the number of the current page

Only :yaml:`!PageNumber` has an argument:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``first``
        -   The number that the service uses for the first page. Default: ``1``


..  _yaml-recordfield:

!RecordField
~~~~~~~~~~~~

Any field of the record next to the button, or of the content element.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``name``
        -   *Required.* The name of the field in the database

In a form, this is the text that was last saved. Only :yaml:`!FieldValue` includes changes that have not been saved.

..  _yaml-httprequest:

..  _yaml-jsonrequest:

..  _yaml-xmlrequest:

!JsonRequest, !XmlRequest, and !HttpRequest
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Send a request to a service. They only differ in the format in which they send ``data`` and read the response:

*   :yaml:`!JsonRequest` sends and reads JSON. It returns an array, or a part of it.
*   :yaml:`!XmlRequest` sends and reads XML. It returns an array, or a part of it. See :ref:`read-xml` for the names in it.
*   :yaml:`!HttpRequest` sends a text or the content of a file as it is, and an array like a form on a website. It returns the
    response as it is.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``url``
        -   *Required.* The address. Must start with ``http://`` or ``https://``. Can contain variables in curly brackets.
    *   -   ``method``
        -   The HTTP method. Default: ``GET``
    *   -   ``urlVariables``
        -   Values for the variables in ``url``. They are encoded, so they cannot change the rest of the address.
    *   -   ``query``
        -   Parameters for the address, for example ``?city=Oslo``. Do not combine it with a query string in ``url``.
    *   -   ``data``
        -   What to send. Also needs ``method``, for example ``POST``.
    *   -   ``headers``
        -   HTTP headers. ``Content-Type`` is added for ``data``, except for texts and files in :yaml:`!HttpRequest`.
    *   -   ``responsePath``
        -   The part of the response to use, with dots between the levels. By default, you get everything. Not for :yaml:`!HttpRequest`
    *   -   ``lists``
        -   Only for :yaml:`!XmlRequest`. The names of elements that are always a list, also if there is only one
    *   -   ``errorPath``
        -   Where to find the message if the service answers with an error in JSON or XML
    *   -   ``timeout``
        -   How long to wait for an answer, in seconds. Default: ``30``
    *   -   ``cache``
        -   ``lifetime`` and ``stale``, see :ref:`caching`. By default, the response is not cached.

``url``, ``data``, and all values in ``data``, ``urlVariables``, ``query``, and ``headers`` can be other values.

..  code-block:: yaml

    !JsonRequest
      url: 'https://shop.example.com/api/products/{category}'
      urlVariables:
        category: !Input { name: category }
      query:
        inStock: true
      headers:
        X-API-Key: !Setting { extension: my_extension, name: apiKey }
      responsePath: data.products
      errorPath: error.message
      timeout: 5
      cache: { lifetime: 900, stale: 86400 }

..  code-block:: yaml

    !XmlRequest
      url: 'https://news.example.com/feed.xml'
      responsePath: rss.channel.item
      lists: [item, category]

..  code-block:: yaml

    !HttpRequest { url: 'https://images.example.com/logo.png' }

Every status from 400 is an error. TYPO3's own settings for HTTP requests, such as a proxy, also apply. XML that defines its
own entities is refused, because it can be used for attacks.

..  _yaml-setting:

..  _settings:

!Setting
~~~~~~~~

A setting from :file:`ext_conf_template.txt`. Use it for API keys and anything else that differs between sites.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``extension``
        -   *Required.* The extension key
    *   -   ``name``
        -   *Required.* The name of the setting

An environment variable takes precedence over the setting. Its name is ``HIGHLEVEL_``, the extension key, and the name of
the setting in uppercase. For ``apiKey`` in ``my_extension``, that is:

..  code-block:: bash
    :caption: .ddev/.env

    HIGHLEVEL_MY_EXTENSION_APIKEY=abc123

PHP must be able to read the variable with :php:`getenv()`. With DDEV, put it in :file:`.ddev/.env`, keep that file out of
Git, and run :bash:`ddev restart`.

..  _yaml-translatable:

!Translatable
~~~~~~~~~~~~~

Translates a text that starts with ``LLL:``, or all such texts in a list or an object. Everything below the tag belongs to it, so there
are no arguments. Texts for people, such as ``message`` of :ref:`!StopWithError <yaml-stopwitherror>`, do not need it. See
:ref:`translatable`.

..  code-block:: yaml

    !Translatable 'LLL:EXT:my_extension/Resources/Private/Language/locallang.xlf:prompt'


..  _reference-transforming:

Transforming
------------

All of these need a ``value``. In steps, it is the previous result if you leave it out. Values that can work with a file use the
current file if they are the first step, or if they are not in steps.

Most of them work everywhere with a text. What is different is in the description.

..  list-table::
    :header-rows: 1
    :widths: 35 65

    *   -   Value
        -   Result
    *   -   :ref:`!Base64Decode <yaml-base64decode>`
        -   The original of an encoded value
    *   -   :ref:`!Base64Encode <yaml-base64encode>`
        -   An encoded value
    *   -   :ref:`!Bytes <yaml-bytes>`
        -   A readable file size
    *   -   :ref:`!ChangeCase <yaml-changecase>`
        -   Uppercase, lowercase, and similar
    *   -   :ref:`!Crop <yaml-crop>`
        -   A shorter text
    *   -   :ref:`!CropHtml <yaml-crophtml>`
        -   A shorter text with HTML
    *   -   :ref:`!DataUri <yaml-datauri>`
        -   An address that contains a file
    *   -   :ref:`!Date <yaml-date>`
        -   A formatted date
    *   -   :ref:`!Extract <yaml-extract>`
        -   One part of a list or an object
    *   -   :ref:`!FileContent <yaml-filecontent>`
        -   The content of a file
    *   -   :ref:`!FluidTemplate <yaml-fluidtemplate>`
        -   Rendered HTML
    *   -   :ref:`!Hash <yaml-hash>`
        -   A hash
    *   -   :ref:`!HtmlSpecialChars <yaml-htmlspecialchars>`
        -   An escaped text
    *   -   :ref:`!IfEmpty <yaml-ifempty>`
        -   Something else if there is nothing
    *   -   :ref:`!Integer <yaml-integer>`
        -   A whole number
    *   -   :ref:`!JsonDecode <yaml-jsondecode>`
        -   JSON as an array
    *   -   :ref:`!JsonEncode <yaml-jsonencode>`
        -   Data as JSON
    *   -   :ref:`!Length <yaml-length>`
        -   The number of characters or items
    *   -   :ref:`!ListItem <yaml-listitem>`
        -   One item of a list in a text
    *   -   :ref:`!Nl2Br <yaml-nl2br>`
        -   A text with ``<br>``
    *   -   :ref:`!NumberFormat <yaml-numberformat>`
        -   A formatted number
    *   -   :ref:`!Pad <yaml-pad>`
        -   A longer text
    *   -   :ref:`!Replace <yaml-replace>`
        -   A text with something replaced
    *   -   :ref:`!ResizeImage <yaml-resizeimage>`
        -   A smaller image
    *   -   :ref:`!Round <yaml-round>`
        -   A rounded number
    *   -   :ref:`!SaveFile <yaml-savefile>`
        -   A new file
    *   -   :ref:`!Slice <yaml-slice>`
        -   Some items of a list
    *   -   :ref:`!StripHtml <yaml-striphtml>`
        -   A text without tags
    *   -   :ref:`!Substring <yaml-substring>`
        -   A part of a text
    *   -   :ref:`!TextTemplate <yaml-texttemplate>`
        -   A text with values in it
    *   -   :ref:`!Timestamp <yaml-timestamp>`
        -   A date as a number
    *   -   :ref:`!Trim <yaml-trim>`
        -   A text without spaces around it
    *   -   :ref:`!UrlEncode <yaml-urlencode>`
        -   A text for an address
    *   -   :ref:`!Wrap <yaml-wrap>`
        -   A text with something before and after
    *   -   :ref:`!XmlDecode <yaml-xmldecode>`
        -   XML as an array
    *   -   :ref:`!XmlEncode <yaml-xmlencode>`
        -   Data as XML

..  _yaml-base64decode:

!Base64Decode
~~~~~~~~~~~~~

Decodes a text, for example an image from an AI service. A beginning such as ``data:image/png;base64,`` is removed.

No arguments except ``value``.

..  _yaml-base64encode:

!Base64Encode
~~~~~~~~~~~~~

Encodes a text or the content of a file, for example an image for a service.

No arguments except ``value``.

..  code-block:: yaml

    !Base64Encode { value: !FileContent }


..  _yaml-bytes:

!Bytes
~~~~~~

Turns a number of bytes into a readable size.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``labels``
        -   ``iec`` for 1.50 Mi, ``si`` for 1.50 M, or your own, such as ``" B| kB| MB"``. Default: ``iec``
    *   -   ``base``
        -   Only for your own labels: ``1024`` or ``1000``. Default: ``1024``
    *   -   ``decimals``
        -   Default: ``2`` below 20, such as 1.50 Mi, and otherwise ``0``


..  _yaml-changecase:

!ChangeCase
~~~~~~~~~~~

Changes uppercase and lowercase letters. HTML tags stay as they are.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``to``
        -   *Required.* ``upper``, ``lower``, ``capitalize``, ``upperFirst``, ``lowerFirst``, ``upperCamelCase``, or ``lowerCamelCase``

..  code-block:: yaml

    !ChangeCase { value: !FieldValue, to: upper }


..  _yaml-crop:

!Crop
~~~~~

Shortens a text. Use :yaml:`!CropHtml` if it contains HTML.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``maxCharacters``
        -   *Required.* A negative number keeps the end of the text. Can be another value, such as :yaml:`!Input`.
    *   -   ``append``
        -   Text to add if something was removed. Default: ``…``
    *   -   ``respectWordBoundaries``
        -   ``false`` to cut inside words. Default: ``true``

..  code-block:: yaml

    !Crop { value: !FieldValue, maxCharacters: 125 }


..  _yaml-crophtml:

!CropHtml
~~~~~~~~~

Shortens a text with HTML. Tags are not counted, and open ones are closed. The arguments are the same as for
:yaml:`!Crop`.

..  _yaml-datauri:

!DataUri
~~~~~~~~

Turns a file into an address that contains its type and its content, such as ``data:image/png;base64,…``. Works with a file, or with
the content of one.

No arguments except ``value``.

..  code-block:: yaml

    !DataUri { value: !File }


..  _yaml-date:

!Date
~~~~~

Formats a date or a timestamp in the time zone of the server. An empty text stays empty.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``format``
        -   *Required.* See `the PHP documentation <https://www.php.net/manual/datetime.format.php>`__. Can be another value.
    *   -   ``modify``
        -   A change, such as ``+1 week``

..  code-block:: yaml

    !Date { value: '2026-12-30T10:00:00Z', format: 'd.m.Y' }


..  _yaml-extract:

!Extract
~~~~~~~~

Gets one part of a list or an object. Throws an error if there is nothing.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``path``
        -   *Required.* With dots between the levels, such as ``data.events.0.name``. Lists start with 0.

..  code-block:: yaml

    !Steps
      - !HttpRequest { url: 'https://api.example.com/event.json' }
      - !JsonDecode
      - !Extract { path: event.name }


..  _yaml-filecontent:

!FileContent
~~~~~~~~~~~~

Reads what is in a file. Only works with a file.

No arguments except ``value``.

..  code-block:: yaml

    !FileContent


..  _yaml-fluidtemplate:

!FluidTemplate
~~~~~~~~~~~~~~

Renders a Fluid template. Works with every kind of value. See :ref:`templates`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``template``
        -   *Required.* Such as ``EXT:my_extension/Resources/Private/Templates/Event.fluid.html``

..  code-block:: yaml

    !FluidTemplate
      template: 'EXT:my_extension/Resources/Private/Templates/Teaser.fluid.html'
      value: { title: !FieldValue }


..  _yaml-hash:

!Hash
~~~~~

Creates a hash of a text.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``algorithm``
        -   For example ``md5``. Default: ``sha256``


..  _yaml-htmlspecialchars:

!HtmlSpecialChars
~~~~~~~~~~~~~~~~~

Escapes a text for HTML. You do not need it in Fluid templates, which do this themselves.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``preserveEntities``
        -   ``true`` to leave ``&amp;`` as it is. Default: ``false``


..  _yaml-ifempty:

!IfEmpty
~~~~~~~~

Uses something else if a text is empty or has only spaces, or if a list has no items. The number 0 is not empty.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``then``
        -   *Required.* A text or another value. It is only loaded if it is needed, so it can also be a second :yaml:`!JsonRequest`.

..  code-block:: yaml

    !IfEmpty { value: !FieldValue, then: !RecordField { name: header } }


..  _yaml-integer:

!Integer
~~~~~~~~

Turns a text into a whole number. Everything after the number is removed.

No arguments except ``value``.

..  _yaml-jsondecode:

!JsonDecode
~~~~~~~~~~~

Turns JSON into a list or an object. To read JSON from a service, use :ref:`!JsonRequest <yaml-jsonrequest>`.

No arguments except ``value``.

..  code-block:: yaml

    !JsonDecode { value: !FieldValue }


..  _yaml-jsonencode:

!JsonEncode
~~~~~~~~~~~

Turns data into JSON. Everything below the tag is the data, so there are no arguments. In steps, it is the previous result if
there is nothing below the tag.

..  code-block:: yaml

    !JsonEncode
      title: !FieldValue
      tags: [news, sport]


..  _yaml-length:

!Length
~~~~~~~

Counts the characters of a text, or the items of a list. Tags count as well, so remove them first from a text with HTML.

No arguments except ``value``.

..  code-block:: yaml

    !Length { value: !StripHtml { value: !FieldValue } }


..  _yaml-listitem:

!ListItem
~~~~~~~~~

Takes one item from a text that is a list.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``index``
        -   *Required.* Starts with ``0``. Negative numbers count from the end: ``-1`` is the last item.
    *   -   ``separator``
        -   Default: ``,``

..  code-block:: yaml

    !ListItem { value: 'red, green, blue', index: -1, separator: ', ' }


..  _yaml-nl2br:

!Nl2Br
~~~~~~

Adds a ``<br>`` before every line break.

No arguments except ``value``.

..  _yaml-numberformat:

!NumberFormat
~~~~~~~~~~~~~

Formats a number for people.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``decimals``
        -   Default: ``0``
    *   -   ``decimalPoint``
        -   Default: ``.``
    *   -   ``thousandsSeparator``
        -   Default: ``,``

..  code-block:: yaml

    !NumberFormat { value: '1234.5', decimals: 2, decimalPoint: ',', thousandsSeparator: ' ' }


..  _yaml-pad:

!Pad
~~~~

Makes a text longer, for example ``7`` to ``007``.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``length``
        -   *Required.* The new number of characters. Longer texts are not changed.
    *   -   ``with``
        -   Default: a space
    *   -   ``side``
        -   ``left``, ``right``, or ``both``. Default: ``right``

..  code-block:: yaml

    !Pad { value: '7', length: 3, with: '0', side: left }


..  _yaml-replace:

!Replace
~~~~~~~~

Replaces a part of a text.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``search``
        -   *Required.* The text to look for. Can be another value.
    *   -   ``replace``
        -   The new text. Can be another value. Default: nothing, so that the text is removed
    *   -   ``regularExpression``
        -   ``true`` if ``search`` is a regular expression with delimiters. Default: ``false``

..  code-block:: yaml

    !Replace { value: !FieldValue, search: '/\s+/', replace: ' ', regularExpression: true }


..  _yaml-resizeimage:

!ResizeImage
~~~~~~~~~~~~

Makes the content of an image file smaller. See :ref:`resize-images`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``maxWidth``
        -   *Required.* In pixels
    *   -   ``maxHeight``
        -   *Required.* In pixels
    *   -   ``format``
        -   ``avif``, ``gif``, ``jpg``, ``png``, or ``webp``. Default: the format of the image

..  code-block:: yaml

    !ResizeImage { value: !FileContent, maxWidth: 1500, maxHeight: 1500 }


..  _yaml-round:

!Round
~~~~~~

Rounds a number.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``decimals``
        -   Default: ``0``
    *   -   ``mode``
        -   ``nearest``, ``up``, or ``down``. Default: ``nearest``


..  _yaml-savefile:

!SaveFile
~~~~~~~~~

Saves a new file and returns it. Works with the content of a file, or with a file, which is copied then. Only for field, media, folder, and record buttons. See :ref:`files-and-images`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``name``
        -   *Required.* Any text. It becomes a valid file name, and the extension is added.
    *   -   ``folder``
        -   The UID of the file storage and the path, such as ``1:/images/generated/``. Folders that do not exist are created. Default: see :ref:`file-folder`
    *   -   ``metadata``
        -   Texts for the metadata of the file, such as :yaml:`{ title: !Input { name: title } }`


..  _yaml-slice:

!Slice
~~~~~~

Takes some items from a list.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``offset``
        -   How many items to skip. A negative number counts from the end. Default: ``0``
    *   -   ``length``
        -   How many items to take. Default: all up to the end

..  code-block:: yaml

    !Steps
      - !JsonRequest { url: 'https://api.example.com/events' }
      - !Slice { length: 5 }


..  _yaml-striphtml:

!StripHtml
~~~~~~~~~~

Removes HTML tags.

No arguments except ``value``.

..  _yaml-substring:

!Substring
~~~~~~~~~~

Takes a part of a text.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``start``
        -   Starts with ``0``. Negative numbers count from the end. Default: ``0``
    *   -   ``length``
        -   Default: everything up to the end


..  _yaml-texttemplate:

!TextTemplate
~~~~~~~~~~~~~

Fills in ``{name}`` and ``{event.name}`` in a text. Nothing is escaped. Works with every kind of value. See :ref:`templates`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``template``
        -   *Required.* The text. Can be another value, such as a :ref:`setting <yaml-setting>`.

..  code-block:: yaml

    !TextTemplate
      template: 'Describe {title} in the language {language}.'
      value: { title: !FieldValue, language: !Language }


..  _yaml-timestamp:

!Timestamp
~~~~~~~~~~

Turns a date into the number of seconds since 1970. An empty text stays empty.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``modify``
        -   A change, such as ``+1 week``


..  _yaml-trim:

!Trim
~~~~~

Removes spaces and line breaks at the beginning and the end.

No arguments except ``value``.

..  _yaml-urlencode:

!UrlEncode
~~~~~~~~~~

Encodes a text for an address. Requests already do this for ``query`` and ``urlVariables``.

No arguments except ``value``.

..  _yaml-wrap:

!Wrap
~~~~~

Adds text before and after. Spaces are kept.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``before``
        -   Can be another value. Default: nothing
    *   -   ``after``
        -   Can be another value. Default: nothing

..  code-block:: yaml

    !Wrap { value: !FieldValue, before: '« ', after: ' »' }


..  _yaml-xmldecode:

!XmlDecode
~~~~~~~~~~

Turns XML into an array. To read XML from a service, use :ref:`!XmlRequest <yaml-xmlrequest>`. See :ref:`read-xml` for the names in it,
and the :ref:`limits <xml-limits>`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``lists``
        -   The names of elements that are always a list, also if there is only one

..  code-block:: yaml

    !XmlDecode { value: !FieldValue, lists: [item] }


..  _yaml-xmlencode:

!XmlEncode
~~~~~~~~~~

Turns data into XML. Everything below the tag is the data, so there are no arguments. There must be one outermost element. In
steps, it is the previous result if there is nothing below the tag. See :ref:`write-xml`, and the :ref:`limits <xml-limits>`.

..  code-block:: yaml

    !XmlEncode
      event:
        _id: 42
        title: !FieldValue


..  _stdwrap:

Coming From stdWrap
~~~~~~~~~~~~~~~~~~~

These values replace the text functions of TypoScript's stdWrap. There is no fixed order, and every option has a name:

..  list-table::
    :header-rows: 1
    :widths: 45 55

    *   -   stdWrap
        -   Here
    *   -   ``trim``, ``stripHtml``, ``hash``, ``substring``
        -   The value with the same name
    *   -   ``case``
        -   ``!ChangeCase``
    *   -   ``crop``, ``cropHTML``
        -   ``!Crop``, ``!CropHtml``
    *   -   ``wrap``, ``noTrimWrap``, ``innerWrap``, ``outerWrap``
        -   ``!Wrap``. What is inside or outside depends on the order of the steps.
    *   -   ``ifEmpty``, ``ifBlank``, ``ifNull``
        -   ``!IfEmpty``. Different from ``ifEmpty`` in stdWrap, 0 is not empty.
    *   -   ``if``, ``required``
        -   :ref:`!If <yaml-if>` with :ref:`conditions <condition-values>`
    *   -   ``override``
        -   ``!IfEmpty``, with the override as ``value`` and the original as ``then``
    *   -   ``replacement``
        -   One ``!Replace`` for each replacement
    *   -   ``listNum``, ``split``
        -   ``!ListItem``
    *   -   ``strPad``
        -   ``!Pad``
    *   -   ``intval``, ``round``, ``numberFormat``, ``bytes``
        -   ``!Integer``, ``!Round``, ``!NumberFormat``, ``!Bytes``
    *   -   ``date``, ``strtotime``
        -   ``!Date``, ``!Timestamp``. An empty text does not become the current date.
    *   -   ``br``, ``brTag``
        -   ``!Nl2Br``, or ``!Replace`` for other tags
    *   -   ``htmlSpecialChars``, ``rawUrlEncode``
        -   ``!HtmlSpecialChars``, ``!UrlEncode``
    *   -   ``char``
        -   Write the character. For a line break, use double quotes: ``"\n"``.

Functions that evaluate their content or load something else, such as ``insertData`` and ``cObject``, have no replacement. See
:ref:`security`.

..  _reference-conditions:

Conditions
----------

All work everywhere. Except for :yaml:`!All` and :yaml:`!Any`, they have the argument ``value``. You can leave it out in steps. See
:ref:`conditions`.

..  list-table::
    :header-rows: 1
    :widths: 35 65

    *   -   Value
        -   True if
    *   -   :ref:`!All <yaml-all>`
        -   All conditions are true
    *   -   :ref:`!Any <yaml-any>`
        -   At least one condition is true
    *   -   :ref:`!Contains <yaml-contains>`
        -   A text or a list contains something
    *   -   :ref:`!IsEmpty <yaml-isempty>`
        -   There is no text or no item
    *   -   :ref:`!IsEqual <yaml-isequal>`
        -   Two texts are the same
    *   -   :ref:`!IsGreater <yaml-isgreater>`
        -   A number is higher
    *   -   :ref:`!IsLess <yaml-isless>`
        -   A number is lower
    *   -   :ref:`!IsOneOf <yaml-isoneof>`
        -   A text is in a list
    *   -   :ref:`!Matches <yaml-matches>`
        -   A regular expression finds something
    *   -   :ref:`!Not <yaml-not>`
        -   A condition is not true


..  _yaml-all:

!All
~~~~

True if all conditions in the list are true. Stops at the first one that is not, and does not load the ones after it. Has no
named arguments.

..  code-block:: yaml

    !All
      - !Setting { extension: my_extension, name: isActive }
      - !IsEmpty { value: !FieldValue }


..  _yaml-any:

!Any
~~~~

True if at least one condition in the list is true. Stops at the first one that is, and does not load the ones after it. Has
no named arguments.

..  code-block:: yaml

    !Any
      - !IsEmpty { value: !FieldValue }
      - !IsEqual { value: !FieldValue, to: 'Untitled' }


..  _yaml-contains:

!Contains
~~~~~~~~~

True if a text contains another one, or if a list has an item with exactly this text. Uppercase and lowercase letters are
different.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``search``
        -   *Required.* A text or another value

..  code-block:: yaml

    !Contains { value: !FieldValue, search: 'TYPO3' }


..  _yaml-isempty:

!IsEmpty
~~~~~~~~

True if a text is empty or has only spaces, or if a list has no items. The number 0 is not empty. No arguments except
``value``.

..  code-block:: yaml

    !IsEmpty { value: !FieldValue }


..  _yaml-isequal:

!IsEqual
~~~~~~~~

True if two texts are exactly the same. Numbers are compared as text, so 1 and 1.0 are different.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``to``
        -   *Required.* A text, a number, or another value

..  code-block:: yaml

    !IsEqual { value: !FieldValue, to: !RecordField { name: header } }


..  _yaml-isgreater:

!IsGreater
~~~~~~~~~~

True if a number is higher than another one. Throws an error if one of them is not a number.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``than``
        -   *Required.* A number or another value

..  code-block:: yaml

    !IsGreater { value: !Length { value: !FieldValue }, than: 125 }


..  _yaml-isless:

!IsLess
~~~~~~~

True if a number is lower than another one. Throws an error if one of them is not a number.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``than``
        -   *Required.* A number or another value

..  code-block:: yaml

    !IsLess { value: !RecordField { name: width }, than: 50 }


..  _yaml-isoneof:

!IsOneOf
~~~~~~~~

True if a text is exactly the same as one in a list.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``values``
        -   *Required.* A list of texts, numbers, or other values

..  code-block:: yaml

    !IsOneOf { value: !Language, values: [de, fr] }


..  _yaml-matches:

!Matches
~~~~~~~~

True if a regular expression finds something in a text.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``pattern``
        -   *Required.* With delimiters, such as ``/^[A-Z]/``. Add ``i`` at the end to ignore the case, and ``u`` for letters such as ä.

..  code-block:: yaml

    !Matches { value: !FieldValue, pattern: '/^https?:/i' }


..  _yaml-not:

!Not
~~~~

Turns a condition around. No arguments except ``value``.

..  code-block:: yaml

    !Not { value: !IsEmpty { value: !FieldValue } }


..  _reference-flow:

Flow
----

..  list-table::
    :header-rows: 1
    :widths: 24 30 14 20 12

    *   -   Value
        -   Result
        -   Fields and buttons
        -   Content elements
        -   Widgets
    *   -   :ref:`!Cache <yaml-cache>`
        -   A remembered value
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!If <yaml-if>`
        -   The value of the first true condition
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!Previous <yaml-previous>`
        -   The result of the step before
        -   In steps
        -   In steps
        -   In steps
    *   -   :ref:`!Steps <yaml-steps>`
        -   The result of the last step
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!StopQuietly <yaml-stopquietly>`
        -   None. Everything ends.
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!StopWithError <yaml-stopwitherror>`
        -   None. Everything ends with a message.
        -   ✓
        -   ✓
        -   ✓
    *   -   :ref:`!Switch <yaml-switch>`
        -   The value of the matching case
        -   ✓
        -   ✓
        -   ✓

..  _yaml-cache:

!Cache
~~~~~~

Remembers the result of another value. See :ref:`caching`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``value``
        -   The value to remember. *Required*, except when :yaml:`!Cache` is a step of its own
    *   -   ``lifetime``
        -   *Required.* How long the result is fresh, in seconds
    *   -   ``stale``
        -   How much longer the old result can be used after an error, in seconds. Default: ``0``


..  _yaml-if:

!If
~~~

Uses the value of the first condition that is true. See :ref:`if`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``condition``
        -   *Required.* See :ref:`condition-values`
    *   -   ``then``
        -   *Required.* The value if the condition is true
    *   -   ``elseIf``
        -   A list of more conditions. Each item has a ``condition`` and ``then``.
    *   -   ``else``
        -   The value if no condition is true. *Required* outside of steps. Default in steps: the previous result

..  code-block:: yaml

    !If
      condition: !IsEmpty { value: !FieldValue }
      then: !RecordField { name: header }
      else: !FieldValue


..  _yaml-previous:

!Previous
~~~~~~~~~

The result of the previous step in :ref:`!Steps <yaml-steps>`. No arguments. To get a part of it, use
:ref:`!Extract <yaml-extract>`.

..  _yaml-steps:

!Steps
~~~~~~

Runs a list of values from top to bottom. It has no named arguments. See :ref:`steps`.

..  _yaml-stopquietly:

!StopQuietly
~~~~~~~~~~~~

Ends everything without an error and changes nothing. No arguments. See :ref:`stop`.

..  _yaml-stopwitherror:

!StopWithError
~~~~~~~~~~~~~~

Ends everything and shows a message. See :ref:`stop`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``message``
        -   *Required.* A text, a :ref:`label <localization>`, or another value

..  code-block:: yaml

    !StopWithError { message: 'Please enter a title first.' }


..  _yaml-switch:

!Switch
~~~~~~~

Uses the value of the case with the same text. See :ref:`switch`.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``value``
        -   The text to compare. *Required* outside of steps. Default in steps: the previous result
    *   -   ``cases``
        -   *Required.* Text: value
    *   -   ``default``
        -   The value if no case matches. *Required* outside of steps. Default in steps: the previous result

..  code-block:: yaml

    !Switch
      value: !Language
      cases: { de: 'Hallo', fr: 'Bonjour' }
      default: Hello
