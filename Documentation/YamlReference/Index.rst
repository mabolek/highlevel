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
    :widths: 25 35 15 25

    *   -   Value
        -   Result
        -   Field buttons
        -   Content elements
    *   -   :ref:`!FieldValue <yaml-fieldvalue>`
        -   The value of the field
        -   ✓
        -
    *   -   :ref:`!FileContent <yaml-filecontent>`
        -   The content of the file
        -   ✓
        -
    *   -   :ref:`!Input <yaml-input>`
        -   What the editor entered
        -
        -   ✓
    *   -   :ref:`!ItemId <yaml-itemid>`
        -   The identifier of the item
        -
        -   Only in ``singleView.value``
    *   -   :ref:`!ItemsPerPage <yaml-pagination>`
        -   The number of items per page
        -
        -   With ``pagination``
    *   -   :ref:`!PageNumber <yaml-pagination>`
        -   The current page of a list
        -
        -   With ``pagination``
    *   -   :ref:`!PageOffset <yaml-pagination>`
        -   The number of items to skip
        -
        -   With ``pagination``
    *   -   :ref:`!Language <yaml-language>`
        -   The language of the page or record
        -   ✓
        -   ✓
    *   -   :ref:`!RecordField <yaml-recordfield>`
        -   Another field of the record
        -   ✓
        -   ✓
    *   -   :ref:`!RestRequest <yaml-restrequest>`
        -   The response of a service
        -   ✓
        -   ✓
    *   -   :ref:`!Setting <yaml-setting>`
        -   An extension setting
        -   ✓
        -   ✓

..  _yaml-fieldvalue:

!FieldValue
~~~~~~~~~~~

The current value of the field next to the button, including changes that have not been saved. No arguments.

..  _yaml-filecontent:

!FileContent
~~~~~~~~~~~~

The content of the file that belongs to the record. It works for buttons in ``sys_file_metadata`` and
``sys_file_reference``. No arguments.

..  _yaml-input:

!Input
~~~~~~

What the editor entered in a field of the content element.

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

The language of the page in a content element, and the language of the record in a field button, for example ``en``. It
comes from the ``locale`` in the site configuration.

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

..  _yaml-restrequest:

!RestRequest
~~~~~~~~~~~~

Sends a request to a service that answers with JSON.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``url``
        -   *Required.* The address. Can contain variables in curly brackets.
    *   -   ``method``
        -   The HTTP method. Default: ``GET``
    *   -   ``urlVariables``
        -   Values for the variables in ``url``. They are encoded, so they cannot change the rest of the address.
    *   -   ``query``
        -   Parameters for the address, for example ``?city=Oslo``. Do not combine it with a query string in ``url``.
    *   -   ``json``
        -   Data to send in the body of the request. Can have any number of levels. Also needs ``method``, for example ``POST``.
    *   -   ``headers``
        -   HTTP headers
    *   -   ``responsePath``
        -   The part of the response to use, with dots between the levels. By default, you get everything.
    *   -   ``errorPath``
        -   Where to find the message if the service answers with an error
    *   -   ``timeout``
        -   How long to wait for an answer, in seconds. Default: ``30``
    *   -   ``cache``
        -   ``lifetime`` and ``stale``, see :ref:`caching`. By default, the response is not cached.

``url`` and all values in ``urlVariables``, ``query``, ``json``, and ``headers`` can be other values.

..  code-block:: yaml

    !RestRequest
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

Every status from 400 is an error. TYPO3's own settings for HTTP requests, such as a proxy, also apply.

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

..  _reference-transforming:

Transforming
------------

..  list-table::
    :header-rows: 1
    :widths: 25 35 15 25

    *   -   Value
        -   Result
        -   Field buttons
        -   Content elements
    *   -   :ref:`!Base64Encode <yaml-base64encode>`
        -   An encoded value
        -   ✓
        -   ✓
    *   -   :ref:`!StdWrap <yaml-stdwrap>`
        -   A formatted text
        -   ✓
        -   ✓

..  _yaml-base64encode:

!Base64Encode
~~~~~~~~~~~~~

Encodes a text or the content of a file.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``value``
        -   *Required* outside of steps. The value to encode

..  code-block:: yaml

    !Base64Encode { value: !FileContent }


..  _yaml-stdwrap:

!StdWrap
~~~~~~~~

Formats a text with the functions of TypoScript's
`stdWrap <https://docs.typo3.org/permalink/t3tsref:stdwrap>`__.

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Argument
        -   Description
    *   -   ``value``
        -   *Required* outside of steps. The text to format
    *   -   All others
        -   stdWrap functions with their options

..  code-block:: yaml

    !StdWrap
      value: !FieldValue
      ifEmpty: 'No title'
      trim: true
      replacement:
        10: { search: '&', replace: 'and' }
      crop: '50|…|1'

These functions are available, in the order in which stdWrap runs them:

``override``, ``ifNull``, ``ifEmpty``, ``ifBlank``, ``listNum``, ``trim``, ``strPad``, ``split``, ``replacement``, ``char``, ``intval``, ``hash``, ``round``, ``numberFormat``, ``date``, ``strtotime``, ``case``, ``bytes``, ``substring``, ``cropHTML``, ``stripHtml``, ``crop``, ``rawUrlEncode``, ``htmlSpecialChars``, ``br``, ``brTag``, ``innerWrap``, ``wrap``, ``noTrimWrap``, ``outerWrap``.

*   **The order is fixed.** stdWrap ignores the order in which you write the functions. Highlevel therefore reports an
    error if it is different. For another order, use several :yaml:`!StdWrap` in :ref:`!Steps <yaml-steps>`.
*   **Other functions are not available.** Some would let editors or services read data from your database, some need a
    frontend page, and some would hide program logic. See :ref:`security`.
*   Options that contain other options can read the record: :yaml:`ifEmpty: { field: header }`.

..  _reference-flow:

Flow
----

..  list-table::
    :header-rows: 1
    :widths: 25 35 15 25

    *   -   Value
        -   Result
        -   Field buttons
        -   Content elements
    *   -   :ref:`!Cache <yaml-cache>`
        -   A remembered value
        -   ✓
        -   ✓
    *   -   :ref:`!Previous <yaml-previous>`
        -   The result of the step before
        -   In steps
        -   In steps
    *   -   :ref:`!Steps <yaml-steps>`
        -   The result of the last step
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


..  _yaml-previous:

!Previous
~~~~~~~~~

The result of the previous step in :ref:`!Steps <yaml-steps>`. No arguments.

..  _yaml-steps:

!Steps
~~~~~~

Runs a list of values from top to bottom. It has no named arguments. See :ref:`steps`.
