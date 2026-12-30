..  include:: /Includes.rst.txt

..  _named-values:

============
Named Values
============

Give a value a name to use it more than once. The name works like any other tag, in your own and in all other
extensions:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    values:
      EventsApi: !RestRequest
        url: 'https://api.example.com/{resource}'
        headers:
          X-API-Key: !Setting { extension: my_extension, name: apiKey }
        timeout: 5

    integrations:
      events: !ListContentElement
        label: 'Events'
        value: !EventsApi
          urlVariables: { resource: events }
          cache: { lifetime: 600 }

      venues: !ListContentElement
        label: 'Venues'
        value: !EventsApi
          urlVariables: { resource: venues }
          cache: { lifetime: 86400 }

This is the same as writing the whole :yaml:`!RestRequest` twice. It works with every value, for example with a format
that all your buttons share:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    values:
      Teaser: !StdWrap { stripHtml: true, crop: '150|…|1' }

    integrations:
      shorten: !FieldButton
        field: pages.description
        label: 'Shorten'
        value: !Teaser { value: !FieldValue }

Add and Replace Arguments
-------------------------

Arguments that you write where you use the name win over those behind it:

*   Arguments with keys of their own, such as ``headers``, ``query``, and ``cache``, are merged key by key.
*   Everything else is replaced, including lists.
*   :yaml:`cache: ~` turns caching off, and :yaml:`headers: {}` removes all headers.
*   The functions of :yaml:`!StdWrap` are put in the right order for you.

A name for :yaml:`!Steps` takes no arguments, because it would not be clear which step they belong to:

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    values:
      CleanText: !Steps
        - !StdWrap { trim: true, stripHtml: true }
        - !StdWrap { case: lower }

    integrations:
      cleanUp: !FieldButton
        field: tt_content.header
        label: 'Clean Up'
        value: !CleanText

Names
-----

Names must be unique across all extensions, also among :ref:`your own values <own-values>` in PHP. Use a prefix, such as
``my:Teaser``, if you publish your extension.

A named value can use other named values. The order does not matter, but they cannot use each other in a circle.

Values are checked where they are used. If a named value contains :yaml:`!FieldValue`, it still only works in field
buttons.
