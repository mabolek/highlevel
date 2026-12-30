..  include:: /Includes.rst.txt

..  _quick-start:

===========
Quick Start
===========

Both examples assume that you have :ref:`prepared your extension <prepare-extension>`.

Your First Button
-----------------

..  rst-class:: bignums

1.  Create the file

    ..  code-block:: yaml
        :caption: EXT:my_extension/Configuration/Highlevel.yaml

        integrations:
          tidyUp: !FieldButton
            field: tt_content.header
            label: 'Tidy Up'
            value: !StdWrap { value: !FieldValue, trim: true, stripHtml: true }


2.  Flush the caches

    ..  code-block:: bash

        ddev typo3 cache:flush


3.  Try it

    Edit a content element. There is a new button next to the header. Click it, and the text changes. As with any
    other change in the form, it is only stored when you save.

Your First Content Element
--------------------------

..  rst-class:: bignums

1.  Describe the element

    ..  code-block:: yaml
        :caption: EXT:my_extension/Configuration/Highlevel.yaml

        # Add this below "integrations", next to your button
        integrations:
          # …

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


2.  Create the template

    It has the name of the element, starting with an uppercase letter:

    ..  literalinclude:: /Examples/_Weather.fluid.html
        :language: html
        :caption: EXT:my_extension/Resources/Private/ContentElements/Weather.fluid.html


3.  Flush the caches and add the element to a page

    It is in the list of new content elements, and "City" is in its form.
