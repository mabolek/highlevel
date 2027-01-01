..  include:: /Includes.rst.txt

..  _php-reference:

=============
PHP Reference
=============

..  contents::
    :local:

Attributes
----------

..  list-table::
    :header-rows: 1
    :widths: 25 25 50

    *   -   Attribute
        -   Used on
        -   Description
    *   -   ``#[FieldButton]``
        -   Class
        -   Creates a :ref:`field button <field-buttons>`. Arguments: ``field``, ``label``, ``icon``, ``confirm``, ``fileExtensions``, ``fields``
    *   -   ``#[FieldInformation]``
        -   Class
        -   Creates :ref:`field information <field-information>`. Arguments: ``field``, ``label``, ``fileExtensions``
    *   -   ``#[MediaButton]``
        -   Class
        -   Creates a :ref:`button for files and folders <media-button>`. Arguments: ``label``, ``field``, ``icon``, ``confirm``, ``fileExtensions``, ``recursive``, ``fields``
    *   -   ``#[FolderButton]``
        -   Class
        -   Creates a :ref:`button for the folder itself <folder-button>`. Arguments: ``label``, ``icon``, ``fields``
    *   -   ``#[RecordButton]``
        -   Class
        -   Creates a :ref:`button for records and pages <record-button>`. Arguments: ``table``, ``label``, ``field``, ``icon``, ``confirm``, ``recursive``, ``fields``
    *   -   ``#[DashboardWidget]``
        -   Class
        -   Creates a :ref:`dashboard widget <dashboard-widgets>`. Arguments: ``label``, ``description``, ``icon``, ``group``, ``height``, ``width``, ``fields``, ``itemTitle``, ``itemLink``, ``template``
    *   -   ``#[ItemContentElement]``
        -   Class
        -   Creates an :ref:`item content element <item-content-elements>`. Arguments: ``name``, ``label``, ``description``, ``icon``, ``group``, ``fields``, ``template``, ``cacheLifetime``
    *   -   ``#[ListContentElement]``
        -   Class
        -   Creates a :ref:`list content element <list-content-elements>`. Same arguments, and also ``singleView`` and ``pagination``
    *   -   ``SingleView``
        -   In ``#[ListContentElement]``
        -   Creates :ref:`single view pages <single-view>`. Arguments: ``identifier``, ``title``, ``value``, ``template``
    *   -   ``Pagination``
        -   In ``#[ListContentElement]``
        -   Splits a list into :ref:`pages <pagination>`. Arguments: ``itemsPerPage``, ``items``, ``total``
    *   -   ``#[ExtensionSetting]``
        -   Constructor parameter, or as ``field`` of a button or information
        -   Gets a :ref:`setting <settings>`. Arguments: ``extensionKey``, ``setting``
    *   -   ``#[YamlValue]``
        -   Class
        -   Makes a class available in YAML. See :ref:`own-values`. Arguments: ``name``, ``usesAllKeys``

Namespaces
----------

The namespaces follow the same groups as this documentation. All start with :php:`Mabolek\Highlevel`:

..  list-table::
    :header-rows: 1
    :widths: 40 60

    *   -   Namespace
        -   Content
    *   -   ``Integration\FieldButton``
        -   ``FieldButton``
    *   -   ``Integration\FieldInformation``
        -   ``FieldInformation``
    *   -   ``Integration\Button``
        -   ``MediaButton``, ``FolderButton``, ``RecordButton``
    *   -   ``Integration\DashboardWidget``
        -   ``DashboardWidget``
    *   -   ``Integration\ContentElement``
        -   ``ItemContentElement``, ``ListContentElement``, ``SingleView``, ``Pagination``
    *   -   ``Value``
        -   ``ValueProvider``, ``ValueTransformer``, ``Precondition``, ``ValueResolver``, ``YamlValue``
    *   -   ``Value\Source``, ``Value\Transform``, ``Value\Flow``
        -   The :ref:`values <values>` that come with Highlevel
    *   -   ``Context``
        -   ``Context``, ``FieldContext``, ``FolderContext``, ``ContentElementContext``, ``DashboardWidgetContext``, ``InputContext``, ``ItemContext``, ``PaginationContext``
    *   -   ``Cache``
        -   ``DataCache``, ``CacheKeyPart``
    *   -   ``Data``
        -   ``NestedArray``, ``Json``, ``Xml``, ``InvalidDataException``
    *   -   ``File``
        -   ``FileWriter``, ``ExtensionDetector``
    *   -   ``Http``
        -   ``JsonClient``, ``XmlClient``, ``HttpClient``, ``ConnectionException``, ``HttpStatusException``, ``InvalidResponseException``
    *   -   ``Settings``
        -   ``ExtensionSetting``

..  _contexts:

Contexts
--------

A context tells your class where it is used. All contexts extend :php:`Context` and have these methods:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Method
        -   Returns
    *   -   ``getTable()``
        -   The table of the record
    *   -   ``getRecord()``
        -   The record from the database. Empty if it has not been saved.
    *   -   ``getRequest()``
        -   The current request
    *   -   ``getPrevious()``
        -   The result of the previous step, or ``null``

:php:`FieldContext` for field buttons, field information, media buttons, and record buttons also has:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Method
        -   Returns
    *   -   ``getField()``
        -   The name of the field
    *   -   ``getUid()``
        -   The UID of the record, or an identifier starting with ``NEW``
    *   -   ``getValue()``
        -   The current value of the field
    *   -   ``getInput()``
        -   What the editor entered in the ``fields`` of the button

:php:`FolderContext` for folder buttons has no table and no record, but :php:`getFolder()` and :php:`getInput()`.

:php:`ContentElementContext` for content elements also has:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Method
        -   Returns
    *   -   ``getInput()``
        -   What the editor entered, by field name
    *   -   ``getItemId()``
        -   The identifier of the item on a single view page. It comes from the visitor.
    *   -   ``getPageNumber()``
        -   The current page of a list with pagination, starting with 1
    *   -   ``getItemsPerPage()``
        -   The number of items per page, or 0 without pagination


:php:`DashboardWidgetContext` for dashboard widgets has no table and no record, but :php:`getInput()` as well.

Three interfaces say what a context can do, no matter where it is used: :php:`InputContext` has :php:`getInput()`,
:php:`ItemContext` has :php:`getItemId()`, and :php:`PaginationContext` has :php:`getPageNumber()` and
:php:`getItemsPerPage()`.

JsonClient
----------

:php:`Mabolek\Highlevel\Http\JsonClient` sends and reads JSON. Inject it in the constructor.

..  code-block:: php

    // Read data
    $result = $this->http->get('https://api.example.com/events', ['city' => 'Oslo'], timeout: 5);

    // Send data
    $result = $this->http->post('https://api.example.com/events', ['name' => 'Concert'], ['X-API-Key' => $this->apiKey]);

    // Everything else
    $result = $this->http->request('PUT', 'https://api.example.com/events/42', data: ['name' => 'Concert']);

Every failure throws an exception with a message that can be shown to editors:

..  list-table::
    :header-rows: 1
    :widths: 35 65

    *   -   Exception
        -   When
    *   -   ``ConnectionException``
        -   There was no answer. The reason is in the TYPO3 log.
    *   -   ``HttpStatusException``
        -   The status is 400 or higher. It is the code of the exception, and ``errorPath`` adds the message of the service.
    *   -   ``InvalidResponseException``
        -   The answer is not JSON, for example a maintenance page. An empty answer is only accepted with status 204 or after sending data.


The result is a :php:`Mabolek\Highlevel\Data\NestedArray`. It gets parts of an array with several levels. You can also use it
for your own arrays, with :php:`new NestedArray($data)`:

..  list-table::
    :header-rows: 1
    :widths: 40 60

    *   -   Use
        -   Description
    *   -   ``$result->get()``
        -   The whole array
    *   -   ``$result->get('data.events')``
        -   The value at a path. Throws an exception if there is nothing.
    *   -   ``$result->string('alt_text')``
        -   The text or number at a path as a string. Throws an exception if there is none.
    *   -   ``$result->find('meta.next')``
        -   The value at a path, or ``null``

XmlClient and HttpClient
------------------------

Both only have the method :php:`request()`, with the same arguments and exceptions as in :php:`JsonClient`.

*   :php:`XmlClient` sends and reads XML. It also returns a :php:`NestedArray`. It has one more argument, ``lists``. See :ref:`read-xml`.
*   :php:`HttpClient` sends a text as it is and an array like a form on a website. It returns the PSR-7 response.

Json and Xml
------------

:php:`Json::encode()`, :php:`Json::decode()`, :php:`Xml::encode()`, and :php:`Xml::decode()` in
:php:`Mabolek\Highlevel\Data` do the same as the values in YAML. If something is wrong, they throw an
:php:`InvalidDataException` with a readable message. XML has :ref:`limits <xml-limits>`.

Values in PHP
-------------

The classes for :ref:`transforming <transforming>` work like functions:

..  code-block:: php

    use Mabolek\Highlevel\Value\Transform\ChangeCase;
    use Mabolek\Highlevel\Value\Transform\Option\LetterCase;

    $title = (new ChangeCase(LetterCase::Upper))($title);

Some of them need the context as a second argument, because their own arguments can be values.

FileWriter
----------

See :ref:`files-in-php`.

DataCache
---------

See :ref:`data-cache`.
