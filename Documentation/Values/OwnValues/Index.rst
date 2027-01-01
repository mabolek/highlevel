..  include:: /Includes.rst.txt

..  _own-values:

===============
Your Own Values
===============

With :php:`#[YamlValue]`, a PHP class becomes available in YAML, in your own and in all other extensions. If you only want
to reuse a value that already exists, :ref:`give it a name <named-values>` instead.

There are two types of classes:

..  list-table::
    :header-rows: 1
    :widths: 18 41 41

    *   -
        -   ValueTransformer
        -   ValueProvider
    *   -   **Starts with**
        -   A value
        -   Nothing
    *   -   **Gives you**
        -   Another value, made from the first one
        -   A value
    *   -   **In steps**
        -   Gets the previous result by default
        -   Gets it only if an argument is :yaml:`!Previous`
    *   -   **Examples**
        -   :yaml:`!Crop`, :yaml:`!JsonDecode`, :yaml:`!SaveFile`
        -   :yaml:`!FieldValue`, :yaml:`!Setting`, all requests

..  _value-transformer:

A Value Transformer
-------------------

Implement :php:`Mabolek\Highlevel\Value\ValueTransformer` and add the method :php:`__invoke()`. The same class can also be a
button:

..  literalinclude:: /Examples/_Shout.php
    :language: php
    :caption: EXT:my_extension/Classes/Shout.php

..  literalinclude:: /Examples/_Shout.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

The type of the first parameter says what your class can work with:

..  list-table::
    :header-rows: 1
    :widths: 25 75

    *   -   Type
        -   What you get
    *   -   ``string``
        -   A text. Numbers become text.
    *   -   ``array``
        -   A list or an object
    *   -   ``File``
        -   A file from TYPO3. If there is no ``value`` and no step before, it is the current file.
    *   -   ``string|File``
        -   One of them. All combinations of the types above are possible.
    *   -   ``mixed``
        -   Everything, without any conversion

Nothing else is converted. If the value has the wrong type, the editor sees what was expected. If it is already clear from the
configuration, :bash:`cache:flush` fails.

*   All other keys in YAML are arguments of the constructor. Give them default values, so that they are optional. None of them
    can be called ``value``.
*   For an argument with a fixed set of options, use a backed enum as its type. A wrong option then stops
    :bash:`cache:flush`.
*   A second parameter can ask for a :ref:`context <contexts>`. With ``FieldContext`` or ``ContentElementContext``, the value can
    only be used for fields and buttons, or in content elements. ``Context`` works everywhere.
*   The method can return a text, a number, an array, or a file.
*   If your class has no arguments and its value is an array, :php:`#[YamlValue('my:Name', usesAllKeys: true)]` makes everything
    below the tag the value, as in :ref:`!JsonEncode <yaml-jsonencode>`.

A Value Provider
----------------

Implement :php:`Mabolek\Highlevel\Value\ValueProvider` if your class does not need a value to start with:

..  literalinclude:: /Examples/_LatestPages.php
    :language: php
    :caption: EXT:my_extension/Classes/LatestPages.php

..  literalinclude:: /Examples/_LatestPages.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

Arguments That Are Values
-------------------------

Both types can have arguments that are values themselves. Use the type :php:`string|ValueProvider`, which also allows :ref:`labels <localization>`, and
:php:`ValueResolver::text($this->title, $context)` to get the text. :php:`ValueResolver::resolve()` returns any kind of value, and
also replaces the values inside an array. A transformer needs ``Context`` as its second parameter for this.

Names
-----

Names must be unique across all extensions. Use a prefix, such as ``my:Shout``, if you publish your extension. Letters,
digits, and the characters ``_``, ``.``, ``:``, and ``-`` are allowed.

Fail Early
----------

If your class can know that it will fail before it gets its value, implement :php:`Mabolek\Highlevel\Value\Precondition`. Its
method :php:`checkPrecondition()` is called before the first step runs. :yaml:`!SaveFile` uses it to check permissions, so that
no service is paid for an image that cannot be saved.

..  _cache-key-part:

Cache Keys
~~~~~~~~~~

If your class reads anything that is not in its arguments, implement :php:`Mabolek\Highlevel\Cache\CacheKeyPart` as
well. :php:`getCacheKeyPart()` returns a text that changes whenever the result can be different. It should be fast,
because it is called on every use.

Without it, Highlevel plays it safe and caches the result separately for each record and language.
