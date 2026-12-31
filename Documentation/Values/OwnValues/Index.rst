..  include:: /Includes.rst.txt

..  _own-values:

===============
Your Own Values
===============

With :php:`#[YamlValue]`, a PHP class becomes available in YAML, in your own and in all other extensions. If you only want
to reuse a value that already exists, :ref:`give it a name <named-values>` instead.

An Invokable Class
------------------

This is the simplest way. The class looks like one for a button, and can be both:

..  literalinclude:: /Examples/_Shout.php
    :language: php
    :caption: EXT:my_extension/Classes/Shout.php

..  literalinclude:: /Examples/_Shout.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

*   A ``string`` parameter of :php:`__invoke()` gets ``value`` from YAML. In steps, that is the previous result by
    default.
*   ``File`` and all :ref:`contexts <contexts>` work as well. With ``FieldContext`` or ``ContentElementContext``, the value
    can only be used for fields and buttons, or in content elements. ``Context`` works everywhere.
*   All other keys in YAML are arguments of the constructor. Give them default values, so that they are optional.
*   The method must return a ``string`` or an ``array``.
*   For an argument with a fixed set of options, use a backed enum as its type. A wrong option then stops
    :bash:`cache:flush`.

A constructor argument of such a class cannot be called ``value``.

Names
-----

Names must be unique across all extensions. Use a prefix, such as ``my:Shout``, if you publish your extension. Letters,
digits, and the characters ``_``, ``.``, ``:``, and ``-`` are allowed.

A Value Provider
----------------

Implement :php:`Mabolek\Highlevel\Value\ValueProvider` if you want arguments that can be values themselves, or if you want to
control the cache key:

..  literalinclude:: /Examples/_LatestPages.php
    :language: php
    :caption: EXT:my_extension/Classes/LatestPages.php

..  literalinclude:: /Examples/_LatestPages.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

To accept other values in an argument, use the type :php:`string|ValueProvider`, and
:php:`ValueResolver::text($this->value, $context)` to get the text. :php:`ValueResolver::resolveAll()` does the same for
all values in an array.

If an argument is called ``value`` and has no default, it gets the previous result in steps.

..  _cache-key-part:

Cache Keys
~~~~~~~~~~

If your class reads anything that is not in its arguments, implement :php:`Mabolek\Highlevel\Cache\CacheKeyPart` as
well. :php:`getCacheKeyPart()` returns a text that changes whenever the result can be different. It should be fast,
because it is called on every use.

Without it, Highlevel plays it safe and caches the result separately for each record and language.
