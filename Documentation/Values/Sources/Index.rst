..  include:: /Includes.rst.txt

..  _sources:

=======
Sources
=======

Sources get something from outside your configuration.

..  list-table::
    :header-rows: 1
    :widths: 35 35 30

    *   -   You need
        -   Use
        -   Available in
    *   -   Data from a service that answers with JSON
        -   :yaml:`!JsonRequest`
        -   Everywhere
    *   -   Data from a service that answers with XML, or a feed
        -   :yaml:`!XmlRequest`
        -   Everywhere
    *   -   A file or a text from an address
        -   :yaml:`!HttpRequest`
        -   Everywhere
    *   -   An API key or another setting
        -   :yaml:`!Setting`
        -   Everywhere
    *   -   The text in the field
        -   :yaml:`!FieldValue`
        -   Fields and buttons
    *   -   Another field of the same record
        -   :yaml:`!RecordField`
        -   Everywhere except widgets
    *   -   The language of the page, record, or user
        -   :yaml:`!Language`
        -   Everywhere
    *   -   The image or document of a record
        -   :yaml:`!File`, or :yaml:`!FileContent` for what is in it
        -   Fields and media buttons
    *   -   What somebody entered
        -   :yaml:`!Input`
        -   Content elements, widgets, and buttons with ``fields``
    *   -   The item of a single view page
        -   :yaml:`!ItemId`
        -   ``singleView.value`` of lists
    *   -   The current page of a list
        -   :yaml:`!PageNumber`, :yaml:`!PageOffset`, :yaml:`!ItemsPerPage`
        -   Lists with ``pagination``

If you use a source in the wrong place, :bash:`cache:flush` tells you.

Ask a Service for JSON
----------------------

:yaml:`!JsonRequest` sends a GET request and returns the JSON response as an array:

..  code-block:: yaml

    value: !JsonRequest
      url: 'https://api.example.com/events/{country}'
      urlVariables:
        country: 'no'
      query:
        city: !Input { name: city }
      headers:
        X-API-Key: !Setting { extension: my_extension, name: apiKey }
      responsePath: data.events
      timeout: 5

*   Use ``urlVariables`` and ``query`` for everything that changes. Both are encoded for you.
*   ``responsePath`` picks the part you need, with dots between the levels.
*   To send data, set ``method`` and ``json``.
*   Add ``cache`` so that the service is not asked every time. See :ref:`caching`.

..  _read-xml:

Read XML and Feeds
------------------

:yaml:`!XmlRequest` works the same way, but the service answers with XML. This content element shows an RSS feed:

..  literalinclude:: /Examples/_Feed.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  literalinclude:: /Examples/_Feed.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/Feed.fluid.html

The XML becomes an array. All names also work in Fluid:

..  list-table::
    :header-rows: 1
    :widths: 45 55

    *   -   XML
        -   In responsePath and Fluid
    *   -   ``<title>News</title>``
        -   ``title``
    *   -   ``<enclosure url="…"/>``
        -   ``enclosure._url``. Attributes start with an underscore.
    *   -   ``<price currency="EUR">12</price>``
        -   ``price._currency`` and ``price._text``
    *   -   ``<dc:creator>Kari</dc:creator>``
        -   ``dc_creator``
    *   -   Several ``<item>`` elements
        -   ``item`` is a list

..  important::
    Add all elements that can occur several times to ``lists``. Nobody can see in the XML whether a single ``<item>`` is the
    only one that is possible. With :yaml:`lists: [item]`, you always get a list, also if there is one item or none.

``responsePath`` starts with the outermost element, here ``rss``.

..  _write-xml:

Write XML
---------

In ``data`` and with :yaml:`!XmlEncode`, the same names become XML:

..  code-block:: yaml

    value: !XmlRequest
      method: POST
      url: 'https://api.example.com/search'
      data:
        search:
          _language: !Language
          city: !Input { name: city }
          tag: [concert, free]

This sends:

..  code-block:: xml

    <?xml version="1.0" encoding="UTF-8"?>
    <search language="en"><city>Oslo</city><tag>concert</tag><tag>free</tag></search>

..  _xml-limits:

Limits of XML
-------------

XML can express more than an array. This is what gets lost:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   What
        -   What happens
    *   -   Prefixes
        -   ``<dc:creator>`` becomes ``dc_creator``, and nobody can tell afterward that the underscore was a colon. If you write XML, use the real name, ``dc:creator``, and declare the prefix with ``_xmlns:dc`` in the outermost element.
    *   -   Lists
        -   A single element only becomes a list if its name is in ``lists``.
    *   -   Order
        -   Elements with the same name are collected in one list. Their order among elements with other names is lost.
    *   -   Text between elements
        -   In ``<p>One <b>two</b> three</p>``, the text becomes ``One  three``, and its position is lost.
    *   -   Comments
        -   They are ignored.

So if you read XML, change it, and write it again, the result can be different. If the XML must look exactly the way you
want, write it with a :ref:`Fluid template <templates>`.

..  _http-request:

Get Everything Else
-------------------

:yaml:`!HttpRequest` returns the response as it is, for example an image, a CSV file, or a text. It can also send data:

..  code-block:: yaml

    value: !HttpRequest
      method: POST
      url: 'https://api.example.com/summary'
      data: !JsonEncode
        text: !Input { name: city }
      headers: { Content-Type: application/json }

The data is sent as it is, so this example turns it into JSON first. An array is sent like a form on a website, which some
services expect for access tokens.

To save a file, see :ref:`save-files`.

For anything that does not use HTTP, such as a database, write :ref:`your own value <own-values>`.
