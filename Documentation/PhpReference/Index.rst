..  include:: /Includes.rst.txt

..  _php-reference:

=============
PHP Reference
=============

..  contents::
    :local:

Attributes
----------

All are in the namespace :php:`Mabolek\Highlevel\Attribute`.

..  list-table::
    :header-rows: 1
    :widths: 25 25 50

    *   -   Attribute
        -   Used on
        -   Description
    *   -   ``#[FieldButton]``
        -   Class
        -   Creates a :ref:`field button <field-buttons>`. Arguments: ``field``, ``label``, ``icon``
    *   -   ``#[ContentElement]``
        -   Class
        -   Creates a :ref:`content element <content-elements>`. Arguments: ``name``, ``label``, ``description``, ``icon``, ``group``, ``fields``, ``list``, ``detail``, ``pagination``, ``template``, ``cacheLifetime``
    *   -   ``Detail``
        -   In ``#[ContentElement]``
        -   Creates :ref:`single view pages <single-view>`. Arguments: ``identifier``, ``title``, ``data``, ``template``
    *   -   ``Pagination``
        -   In ``#[ContentElement]``
        -   Splits a list into :ref:`pages <pagination>`. Arguments: ``itemsPerPage``, ``items``, ``total``
    *   -   ``#[ExtensionSetting]``
        -   Constructor parameter, or as ``field`` of a button
        -   Gets a :ref:`setting <settings>`. Arguments: ``extensionKey``, ``setting``
    *   -   ``#[YamlObject]``
        -   Class
        -   Makes a class available in YAML. See :ref:`own-objects`. Argument: ``name``

..  _contexts:

Contexts
--------

A context tells your class where it is used. Both are in :php:`Mabolek\Highlevel\Context` and have these properties:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Property
        -   Content
    *   -   ``$table``
        -   The table of the record
    *   -   ``$record``
        -   The record from the database. Empty if it has not been saved.
    *   -   ``$request``
        -   The current request
    *   -   ``$previous``
        -   The result of the previous step, or ``null``

:php:`FieldContext` for buttons also has:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Property
        -   Content
    *   -   ``$field``
        -   The name of the field
    *   -   ``$uid``
        -   The UID of the record, or an identifier starting with ``NEW``
    *   -   ``$value``
        -   The current value of the field

:php:`ElementContext` for content elements also has:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Property
        -   Content
    *   -   ``$input``
        -   What the editor entered, by field name
    *   -   ``$itemId``
        -   The identifier of the item on a single view page. It comes from the visitor.
    *   -   ``$page``
        -   The current page of a list with pagination, starting with 1
    *   -   ``$itemsPerPage``
        -   The number of items per page, or 0 without pagination

JsonClient
----------

:php:`Mabolek\Highlevel\Http\JsonClient` sends requests to services that answer with JSON. Inject it in the
constructor.

..  code-block:: php

    // Read data
    $result = $this->http->get('https://api.example.com/events', ['city' => 'Oslo'], timeout: 5);

    // Send data
    $result = $this->http->post('https://api.example.com/events', ['name' => 'Concert'], ['X-API-Key' => $this->apiKey]);

    // Everything else
    $result = $this->http->request('PUT', 'https://api.example.com/events/42', json: ['name' => 'Concert']);

A status from 400 throws an :php:`HttpStatusException` with the status as its code. ``errorPath`` adds the message of the
service to it.

The result is a :php:`JsonResult`:

..  list-table::
    :header-rows: 1
    :widths: 40 60

    *   -   Use
        -   Description
    *   -   ``$result->data``
        -   The whole response as an array
    *   -   ``$result->get('data.events')``
        -   The value at a path. Throws an exception if there is nothing.
    *   -   ``$result->string('alt_text')``
        -   The text or number at a path as a string. Throws an exception if there is none.
    *   -   ``$result->find('meta.next')``
        -   The value at a path, or ``null``

DataCache
---------

See :ref:`data-cache`.
