..  include:: /Includes.rst.txt

..  _caching:

=======
Caching
=======

Requests to other services are slow, can fail, and sometimes cost money. Highlevel can remember results, but only does so
if you tell it to.

..  contents::
    :local:

Cache a Request
---------------

Add ``cache`` to :yaml:`!JsonRequest`, :yaml:`!XmlRequest`, or :yaml:`!HttpRequest`:

..  code-block:: yaml

    value: !JsonRequest
      url: 'https://api.example.com/events'
      cache: { lifetime: 900, stale: 86400 }

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Key
        -   Description
    *   -   ``lifetime``
        -   *Required.* How long the result is fresh, in seconds. During this time, the service is not asked again.
    *   -   ``stale``
        -   How much longer the old result can be used if the service fails, in seconds. Default: ``0``

In this example, the service is asked at most every 15 minutes. If it fails, visitors see data that is up to a day
older. Highlevel then waits a minute before it tries again.

Errors are never cached. If the service says that something does not exist (status 404 or 410), old data is not used.

Cache Something Else
--------------------

:yaml:`!Cache` does the same for any other value, for example a PHP class with :php:`#[YamlValue]`:

..  code-block:: yaml

    value: !Cache
      lifetime: 86400
      value: !GenerateAltText

..  _cache-step:

Cache Several Steps
-------------------

As a step of its own, :yaml:`!Cache` has no ``value``. It remembers the result of all steps before it. As long as that
result is fresh, none of them run:

..  literalinclude:: /Examples/_TranslatedAltText.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

You can use several :yaml:`!Cache` steps. Highlevel starts after the last one that has a fresh result.

What Makes a Result Different
-----------------------------

In YAML, you do not have to think about cache keys. Highlevel builds them from the configuration and from everything the
values read:

*   the value of the field and what the editor entered,
*   the identifier of the item,
*   extension settings, and
*   the content of files, so that a replaced image gets a new text.

The same request in two content elements shares one result.

If a PHP class asks for a :ref:`context <contexts>`, Highlevel cannot know what it uses. The result is
then cached separately for each record and language.

..  warning::
    Things that come from anywhere else are not part of the key, such as the logged-in user or the current time. Do not
    cache results that depend on them.

..  _data-cache:

In PHP
------

Inject :php:`Mabolek\Highlevel\Cache\DataCache` and use :php:`remember()`:

..  code-block:: php

    return $this->cache->remember(
        'weather-' . $city,
        600,
        fn(): array => $this->http->get('https://api.example.com/weather', ['city' => $city])->get(),
        stale: 7200,
        context: $context,
    );

..  list-table::
    :header-rows: 1
    :widths: 20 80

    *   -   Argument
        -   Description
    *   -   ``$key``
        -   Must contain everything the result depends on. Start with a unique name, because all extensions share the cache.
    *   -   ``$lifetime``
        -   How long the result is fresh, in seconds
    *   -   ``$create``
        -   Called if there is no fresh result
    *   -   ``$stale``
        -   How much longer an old result can be used if ``$create`` throws an exception
    *   -   ``$context``
        -   In a content element, pass on the context, so that the page is not cached longer than the data

Cached Pages
------------

TYPO3 also caches the whole page. Highlevel makes sure that a page is never cached longer than

*   the ``cacheLifetime`` of each Highlevel element on it, and
*   the time that the cached data on it is still fresh.

Without ``cache`` or :yaml:`!Cache`, the service is asked each time the page is rendered, which is at most once per
``cacheLifetime`` for each address.

Caching in Buttons
------------------

Think twice before you cache the value of a button. If editors click again because they want a different text from an
AI service, a cache gives them the same one.

Flush the Cache
---------------

The cache is called ``highlevel`` and belongs to the group ``pages``. It is flushed together with the page caches, and
paid services are then asked again. To keep it in the database but in another group, or to use another backend, configure
it like any other cache:

..  code-block:: php
    :caption: config/system/additional.php

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['highlevel']['groups'] = ['system'];

If several visitors open a page right after the data has expired, each of them can cause a request. There is no locking.
