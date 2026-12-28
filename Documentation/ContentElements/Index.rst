..  include:: /Includes.rst.txt

..  _content-elements:

================
Content Elements
================

A content element fetches data and renders it with a Fluid template. Editors can influence the data with input fields.

..  contents::
    :local:

In YAML
-------
..  literalinclude:: /Examples/_Events.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``label``
        -   *Required.* Name of the content element. Can be a language label.
    *   -   ``description``
        -   Shown in the list of new content elements
    *   -   ``icon``
        -   An icon identifier, or the path to an image file starting with ``EXT:``. Default: ``content-plugin``
    *   -   ``group``
        -   Tab in the list of new content elements. Default: ``default``
    *   -   ``fields``
        -   Input fields for the editor. See :ref:`input-fields`.
    *   -   ``data``
        -   *Required.* An object that returns an array, or the name of a PHP class with an :php:`__invoke()` method.
    *   -   ``list``
        -   Set to ``true`` if the data is a list. Not needed with ``detail`` and ``pagination``. Default: ``false``
    *   -   ``detail``
        -   Creates single view pages for the items of a list. See :ref:`single-view`.
    *   -   ``pagination``
        -   Splits a list into pages. See :ref:`pagination`.
    *   -   ``template``
        -   Name of the template. Default: the name of the element, starting with an uppercase letter
    *   -   ``cacheLifetime``
        -   How long pages with this element are cached at most, in seconds. Default: ``3600``. See :ref:`caching`.

The key of the element, here ``events``, must be in lowerCamelCase. Together with the extension key, it becomes the
content type: ``events`` in ``my_extension`` is ``myextension_events``.

In PHP
------

Add the :php:`#[ContentElement]` attribute to a class. Its :php:`__invoke()` method gets an
:ref:`ElementContext <contexts>` and returns an array:

..  literalinclude:: /Examples/_Weather.php
    :language: php
    :caption: EXT:my_extension/Classes/Weather.php

The arguments are the same as in YAML, plus the name as the first one. The class itself takes the place of ``data``.

A class with :php:`#[ContentElement]` can only be one element, but you can also use an :php:`__invoke()` class without
an attribute in YAML: :yaml:`data: MyVendor\MyExtension\Weather`.

Single Items and Lists
----------------------

..  list-table::
    :header-rows: 1
    :widths: 40 25 35

    *   -   Data
        -   Configuration
        -   Template variable
    *   -   One item, for example the weather in a city
        -   Nothing to set
        -   ``{item}``
    *   -   A list
        -   ``list: true``
        -   ``{items}``
    *   -   A list with single view pages
        -   ``detail``
        -   ``{items}``, and ``{item}`` in the single view

In most responses, the list is not at the top level. Use ``responsePath`` to select it, with dots between the levels:
:yaml:`responsePath: data.products`.

..  _input-fields:

Input Fields
------------

Each field needs a ``label`` and a ``type``. A ``description`` is optional. Everything else is
`TCA configuration <https://docs.typo3.org/permalink/t3tca:columns-types>`__, so all field types that work in FlexForms can
be used:

..  code-block:: yaml

    fields:
      city:
        label: 'City'
        description: 'In English'
        type: input
        required: true
      limit:
        label: 'Number of Events'
        type: number
        default: 5
      category:
        label: 'Category'
        type: select
        renderType: selectSingle
        default: books
        items:
          - { label: 'Books', value: books }
          - { label: 'Music', value: music }

Read the values with :yaml:`!Input { name: city }` in YAML, :php:`$context->input['city']` in PHP, and ``{input.city}``
in the template.

The values are stored in the FlexForm field of the content element, so you never need to change the database. A field
cannot be called ``detailPage``, because Highlevel uses that name itself.

Templates
---------

Templates are in :path:`Resources/Private/ContentElements/` in your extension and partials in
:path:`Resources/Private/ContentElements/Partials/`. The layout ``Default`` comes from Fluid Styled Content, and takes
care of the header, the frame, and the spacing:

..  literalinclude:: /Examples/_Events.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/Events.fluid.html

..  list-table::
    :header-rows: 1
    :widths: 20 30 50

    *   -   Variable
        -   Available in
        -   Content
    *   -   ``{item}``
        -   Single items and single view
        -   The item
    *   -   ``{items}``
        -   Lists
        -   All items. With ``detail``, each has the address of its single view in ``_detailUri``.
    *   -   ``{pagination}``
        -   Lists with pagination
        -   Everything needed for the navigation. See :ref:`pagination`.
    *   -   ``{listUri}``
        -   Single view
        -   Address of the current page without an item
    *   -   ``{input}``
        -   Everywhere
        -   What the editor entered
    *   -   ``{error}``
        -   Everywhere
        -   ``true`` if the data could not be loaded. ``{item}`` and ``{items}`` are missing then.
    *   -   ``{data}``
        -   Everywhere
        -   The database record of the content element

Fluid escapes the data, so HTML from the service is shown as text. Read :ref:`security` before you change that.

Override a Template
~~~~~~~~~~~~~~~~~~~

A site package can replace the template of any Highlevel element. Add a path with a number above 5, and put a file with
the same name in it:

..  code-block:: typoscript
    :caption: EXT:my_sitepackage/Configuration/Sets/MySite/setup.typoscript

    lib.contentElement.templateRootPaths.20 = EXT:my_sitepackage/Resources/Private/ContentElements/

..  _pagination:

Pagination
----------

``pagination`` splits a list into pages. What you need depends on the service.

The Service Returns All Items
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Set the number of items per page, and Highlevel does the rest. The number can come from the editor:

..  literalinclude:: /Examples/_News.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

With ``cache``, the service is only asked once for all pages.

The Service Splits the List Itself
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

For long lists, ask for one page at a time:

..  literalinclude:: /Examples/_LargeNews.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

There are three things to do:

*   Send the position in the list. Use :yaml:`!PageOffset` if the service wants the number of items to skip, or
    :yaml:`!PageNumber` if it wants the number of the page. If its first page has the number 0, use
    :yaml:`!PageNumber { first: 0 }`.
*   Tell Highlevel where the list and the total number of items are in the response, with ``items`` and ``total``. Do not
    use ``responsePath`` in this case, because the total would be lost.
*   If you use ``detail``, fetch single items with their own request.

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``itemsPerPage``
        -   A number or an :yaml:`!Input`. Default: ``10``
    *   -   ``items``
        -   Path to the list in the data. By default, the data is the list.
    *   -   ``total``
        -   Path to the number of all items. Set it only if the service splits the list.

Show the Navigation
~~~~~~~~~~~~~~~~~~~

Highlevel has a partial for it. It uses the class names of Bootstrap, and shows nothing if there is only one page:

..  literalinclude:: /Examples/_News.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/News.fluid.html

To change the partial, put your own :file:`Highlevel/Pagination.fluid.html` in the partials folder of your extension, or
override it in a site package with :typoscript:`lib.contentElement.partialRootPaths`. These values are available:

..  list-table::
    :header-rows: 1
    :widths: 45 55

    *   -   Variable
        -   Content
    *   -   ``{pagination.currentPage}``
        -   The current page, starting with 1
    *   -   ``{pagination.lastPage}``
        -   The last page
    *   -   ``{pagination.total}``
        -   The number of all items
    *   -   ``{pagination.itemsPerPage}``
        -   The number of items per page
    *   -   ``{pagination.previousUri}``, ``{pagination.nextUri}``
        -   The addresses of the neighboring pages, or empty
    *   -   ``{pagination.pages}``
        -   The pages to show, each with ``number``, ``uri``, ``isCurrent``, and ``isAfterGap``

A page that does not exist leads to the "page not found" page of the site.

In PHP
~~~~~~

Use :php:`Pagination` in the attribute. The current page is in the context:

..  code-block:: php

    #[ContentElement(
        'news',
        label: 'News',
        pagination: new Pagination(itemsPerPage: 20, items: 'news', total: 'count'),
    )]
    final readonly class News
    {
        public function __construct(
            private NewsRepository $repository,
        ) {}

        public function __invoke(ElementContext $context): array
        {
            return [
                'count' => $this->repository->countAll(),
                'news' => $this->repository->findPage($context->page, $context->itemsPerPage),
            ];
        }
    }

If the class returns all items, leave out ``items`` and ``total``. For a number from the editor, write
:php:`new Pagination(new Input('itemsPerPage'))`.

Readable Addresses
~~~~~~~~~~~~~~~~~~

This route enhancer turns ``/news?highlevel[page][13]=2&cHash=…`` into ``/news/page-2``:

..  code-block:: yaml
    :caption: config/sites/my-site/config.yaml

    routeEnhancers:
      NewsPages:
        type: Simple
        limitToPages: [10]
        routePath: '/page-{page}'
        _arguments:
          page: 'highlevel/page/13'
        aspects:
          page:
            type: StaticRangeMapper
            start: '1'
            end: '100'

``10`` is the UID of the page and ``13`` the UID of the content element. There is no ``cHash``, because TYPO3 knows all
possible pages.

..  _single-view:

Single View Pages
-----------------

With ``detail``, every item in the list gets its own page:

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``identifier``
        -   The key in each item that identifies it, for example ``id`` or ``sku``. Default: ``id``
    *   -   ``title``
        -   The key in the item to use as the title of the page. By default, the title does not change.
    *   -   ``data``
        -   An object or PHP class that fetches one item. By default, the item is taken from the list.
    *   -   ``template``
        -   Name of the template. Default: the name of the list template followed by ``Detail``

The template has the same variables, with ``{item}`` for the item:

..  literalinclude:: /Examples/_EventsDetail.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/EventsDetail.fluid.html

Fetch One Item
~~~~~~~~~~~~~~

If the service has an address for single items, use it in ``detail.data``. :yaml:`!ItemId` is the identifier from the
address of the page:

..  code-block:: yaml

    detail:
      data: !RestRequest
        url: 'https://api.example.com/events/{id}'
        urlVariables:
          id: !ItemId

Without ``detail.data``, Highlevel loads the list and looks for the item in it. Items that are not in the list cannot be
shown, so be careful with input fields that limit the list.

In PHP, use :php:`Detail`. ``data`` is the name of another class, and the identifier is in :php:`$context->itemId`:

..  literalinclude:: /Examples/_EventList.php
    :language: php
    :caption: EXT:my_extension/Classes/EventList.php

..  literalinclude:: /Examples/_SingleEvent.php
    :language: php
    :caption: EXT:my_extension/Classes/SingleEvent.php

..  note::
    The identifier comes from the address, so treat it like any other input from visitors. In PHP, encode it with
    :php:`rawurlencode()`. ``urlVariables`` does this for you.

If an item does not exist, visitors get the "page not found" page of the site. This is the case when the service answers
with status 404 or 410, or when the item is empty or not in the list.

The Same Page or a Separate One
~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~~

By default, the single view replaces the list on the same page. Other content elements on the page are still shown.

To use a separate page, add the same content element to it, and select the page in the field "Single view page" of the
list. ``{listUri}`` then leads to the page with the single view, not to the page with the list. Add your own link in the
template if visitors should be able to go back.

If a page contains the same type of element twice, both show the single view.

..  _readable-urls:

Readable Addresses for Items
~~~~~~~~~~~~~~~~~~~~~~~~~~~~

Without further configuration, addresses look like ``/event?highlevel[myextension_events]=42&cHash=…``. A route enhancer
makes that ``/event/42?cHash=…``:

..  code-block:: yaml
    :caption: config/sites/my-site/config.yaml

    routeEnhancers:
      Events:
        type: Simple
        limitToPages: [3]
        routePath: '/{id}'
        requirements:
          id: '[A-Za-z0-9-]+'
        _arguments:
          id: 'highlevel/myextension_events'

*   ``limitToPages`` must contain the UID of the page with the single view.
*   ``requirements`` must match your identifiers. Items with other identifiers keep the longer address.
*   ``cHash`` stays in the address. It proves that TYPO3 created the link, and prevents others from filling the cache
    with invented identifiers.

When the Service Is Not Available
---------------------------------

The rest of the page is shown as usual, and ``{error}`` is ``true`` in the template. The error is in the TYPO3 log. The
page is only cached for a minute, so TYPO3 soon tries again.

With :ref:`stale <caching>`, visitors see older data and not an error.

Always set a short ``timeout``, for example 5 seconds. A page that is not cached has to wait for the service.
