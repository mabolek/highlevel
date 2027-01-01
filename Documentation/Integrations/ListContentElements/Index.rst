..  include:: /Includes.rst.txt

..  _list-content-elements:

=====================
List Content Elements
=====================

A list content element shows several items, such as events or news. It can split the list into pages and give each item
its own page.

..  contents::
    :local:

In YAML
-------
..  literalinclude:: /Examples/_Events.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

These keys are only for lists. All others are in :ref:`content-element-configuration`.

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``value``
        -   *Required.* A :ref:`value <values>` that returns a list of items, or the name of a PHP class
    *   -   ``singleView``
        -   Creates single view pages for the items. See :ref:`single-view`.
    *   -   ``pagination``
        -   Splits the list into pages. See :ref:`pagination`.

In most responses, the list is not at the top level. Use ``responsePath`` to select it, with dots between the levels:
:yaml:`responsePath: data.products`.

The template has the list in ``{items}``. See :ref:`content-elements` for an example.

In PHP
------

Add the :php:`#[ListContentElement]` attribute to a class. Its :php:`__invoke()` method gets a
:ref:`ContentElementContext <contexts>` and returns a list of arrays. There is an example in :ref:`single-view`.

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
*   If you use ``singleView``, fetch single items with their own request.

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``itemsPerPage``
        -   A number or an :yaml:`!Input`. Default: ``10``
    *   -   ``items``
        -   Path to the list in the value. By default, the value is the list.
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

    #[ListContentElement(
        'news',
        label: 'News',
        pagination: new Pagination(itemsPerPage: 20, items: 'news', total: 'count'),
    )]
    final readonly class News
    {
        public function __construct(
            private NewsRepository $repository,
        ) {}

        public function __invoke(ContentElementContext $context): array
        {
            return [
                'count' => $this->repository->countAll(),
                'news' => $this->repository->findPage($context->getPageNumber(), $context->getItemsPerPage()),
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

With ``singleView``, every item in the list gets its own page:

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``identifier``
        -   The key in each item that identifies it, for example ``id`` or ``sku``. Default: ``id``
    *   -   ``title``
        -   The key in the item to use as the title of the page. By default, the title does not change.
    *   -   ``value``
        -   A value or PHP class that fetches one item. By default, the item is taken from the list.
    *   -   ``template``
        -   Name of the template. Default: the name of the list template followed by ``SingleView``

The template has the same variables, with ``{item}`` for the item:

..  literalinclude:: /Examples/_EventsSingleView.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/EventsSingleView.fluid.html

Fetch One Item
~~~~~~~~~~~~~~

If the service has an address for single items, use it in ``singleView.value``. :yaml:`!ItemId` is the identifier from the
address of the page:

..  code-block:: yaml

    singleView:
      value: !JsonRequest
        url: 'https://api.example.com/events/{id}'
        urlVariables:
          id: !ItemId

Without ``singleView.value``, Highlevel loads the list and looks for the item in it. Items that are not in the list cannot be
shown, so be careful with input fields that limit the list.

In PHP, use :php:`SingleView`. ``value`` is the name of another class, and the identifier is in :php:`$context->getItemId()`:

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
