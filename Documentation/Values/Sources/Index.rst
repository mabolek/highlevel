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
    *   -   Data from a REST service
        -   :yaml:`!RestRequest`
        -   Everywhere
    *   -   An image or another file from an address
        -   :yaml:`!Download`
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
        -   :yaml:`!FileContent`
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

Ask a REST Service
------------------

:yaml:`!RestRequest` sends a GET request and returns the JSON response as an array:

..  code-block:: yaml

    value: !RestRequest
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

For anything that is not JSON over HTTP, such as a database, write :ref:`your own value <own-values>`.
