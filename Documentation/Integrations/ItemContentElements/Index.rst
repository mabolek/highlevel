..  include:: /Includes.rst.txt

..  _item-content-elements:

=====================
Item Content Elements
=====================

An item content element shows one thing, such as the weather in a city or a company profile.

In YAML
-------

..  code-block:: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

    integrations:
      weather: !ItemContentElement
        label: 'Weather'
        fields:
          city: { label: 'City', type: input, required: true }
        value: !RestRequest
          url: 'https://api.example.com/weather'
          query:
            city: !Input { name: city }
          timeout: 5
          cache: { lifetime: 600, stale: 7200 }

``value`` is *required*. It must be an array, which is what you get from a service that answers with an object. All other
keys are in :ref:`content-element-configuration`.

The template has the array in ``{item}``:

..  literalinclude:: /Examples/_Weather.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/Weather.fluid.html

In PHP
------

Add the :php:`#[ItemContentElement]` attribute to a class. Its :php:`__invoke()` method gets a
:ref:`ContentElementContext <contexts>` and returns an array:

..  literalinclude:: /Examples/_Weather.php
    :language: php
    :caption: EXT:my_extension/Classes/Weather.php
