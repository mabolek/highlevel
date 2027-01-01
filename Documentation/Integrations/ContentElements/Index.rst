..  include:: /Includes.rst.txt

..  _content-elements:

================
Content Elements
================

A content element loads a :ref:`value <values>` and renders it with a Fluid template. Editors can influence the value
with input fields. There are two kinds, and this page describes what they have in common.

..  contents::
    :local:

Item or List?
-------------

..  list-table::
    :header-rows: 1
    :widths: 35 40 25

    *   -   Kind
        -   Use it for
        -   Template variable
    *   -   :ref:`Item content element <item-content-elements>`
        -   One item, for example the weather in a city
        -   ``{item}``
    *   -   :ref:`List content element <list-content-elements>`
        -   Several items, for example events. Can have pagination and a single view page for each item.
        -   ``{items}``, and ``{item}`` in the single view

..  _content-element-configuration:

Configuration
-------------

Both kinds have these keys in YAML. In PHP, they are the arguments of the attribute:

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
    *   -   ``template``
        -   Name of the template. Default: the name of the element, starting with an uppercase letter
    *   -   ``cacheLifetime``
        -   How long pages with this element are cached at most, in seconds. Default: ``3600``. See :ref:`caching`.

The name of the entry in YAML, or ``name`` in PHP, must be in lowerCamelCase. Together with the extension key, it becomes
the content type: ``events`` in ``my_extension`` is ``myextension_events``.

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

Read the values with :yaml:`!Input { name: city }` in YAML, :php:`$context->getInput()['city']` in PHP, and ``{input.city}``
in the template.

The values are stored in the FlexForm field of the content element, so you never need to change the database. A field
cannot be called ``singleViewPage``, because Highlevel uses that name itself.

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
        -   All items. With ``singleView``, each has the address of its single view in ``_singleViewUri``.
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
        -   ``true`` if the value could not be loaded. ``{item}`` and ``{items}`` are missing then.
    *   -   ``{errorMessage}``
        -   Everywhere
        -   The message of :ref:`!StopWithError <stop>`. It is empty for all other errors, because their messages are not for visitors.
    *   -   ``{data}``
        -   Everywhere
        -   The database record of the content element

Fluid escapes the values, so HTML from the service is shown as text. Read :ref:`security` before you change that.

Override a Template
~~~~~~~~~~~~~~~~~~~

A site package can replace the template of any Highlevel element. Add a path with a number above 5, and put a file with
the same name in it:

..  code-block:: typoscript
    :caption: EXT:my_sitepackage/Configuration/Sets/MySite/setup.typoscript

    lib.contentElement.templateRootPaths.20 = EXT:my_sitepackage/Resources/Private/ContentElements/

When the Service Is Not Available
---------------------------------

The rest of the page is shown as usual, and ``{error}`` is ``true`` in the template. The error is in the TYPO3 log. The
page is only cached for a minute, so TYPO3 soon tries again.

With :ref:`stale <caching>`, visitors see older data and not an error.

Always set a short ``timeout``, for example 5 seconds. A page that is not cached has to wait for the service.
