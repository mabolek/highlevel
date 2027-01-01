..  include:: /Includes.rst.txt

..  _examples:

========
Examples
========

All examples have been tested with TYPO3 14.3.14 and simulated services. Replace the addresses with those of your service.

..  contents::
    :local:

Generate a Text Alternative
---------------------------

Sends the image to a service and writes the answer to the field. It works for the metadata of a file and for a single
use of the image:

..  literalinclude:: /Examples/_AltText.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  code-block:: text
    :caption: EXT:my_extension/ext_conf_template.txt

    # cat=basic; type=string; label=API Key
    apiKey =

The same button as a :ref:`PHP class <field-buttons>`:

..  literalinclude:: /Examples/_GenerateAltText.php
    :language: php
    :caption: EXT:my_extension/Classes/GenerateAltText.php

Text Alternatives in All Places
-------------------------------

Write the value once with a name, and use it for the field, for files, and for whole folders. Large photos are
:ref:`made smaller <resize-images>` first:

..  literalinclude:: /Examples/_AltTextEverywhere.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

Generate and Translate
----------------------

Two services in a row. The expensive first one is only asked once per image:

..  literalinclude:: /Examples/_TranslatedAltText.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

Generate an Image
-----------------

Asks the editor what the image should show, and adds it to the content element. See :ref:`save-files`:

..  literalinclude:: /Examples/_GenerateImage.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

Clean Up a Heading
------------------

Removes HTML and double spaces, and converts the text to title case. :yaml:`!TitleCase` comes from the ``titlecase``
extension, which must be installed:

..  literalinclude:: /Examples/_CleanUpHeading.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

Events With Single View Pages
-----------------------------
..  literalinclude:: /Examples/_Events.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  literalinclude:: /Examples/_Events.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/Events.fluid.html

..  literalinclude:: /Examples/_EventsSingleView.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/EventsSingleView.fluid.html

News With Pagination
--------------------

The service returns all news items at once, and Highlevel splits the list:

..  literalinclude:: /Examples/_News.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  literalinclude:: /Examples/_News.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/News.fluid.html

If there are too many for one request, the service has to split the list:

..  literalinclude:: /Examples/_LargeNews.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

An RSS Feed
-----------

See :ref:`read-xml` for an explanation:

..  literalinclude:: /Examples/_Feed.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  literalinclude:: /Examples/_Feed.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/Feed.fluid.html

A Service That Needs an Access Token
------------------------------------

Many services want you to ask for a token first (OAuth 2.0 client credentials). The token request is part of the header
and has its own cache, so it is only sent when the token is about to expire:

..  literalinclude:: /Examples/_Products.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

*   :yaml:`!Wrap` keeps the space after "Bearer".
*   The ``lifetime`` of the token should be a bit shorter than the time for which the service accepts it.
*   There is no ``singleView.value``, so the single view takes the product from the list.

..  note::
    This example sends the client data as JSON. Some services only accept form data. In that case, get the token in a PHP
    class.

The Weather as a PHP Class
--------------------------
..  literalinclude:: /Examples/_Weather.php
    :language: php
    :caption: EXT:my_extension/Classes/Weather.php

..  literalinclude:: /Examples/_Weather.fluid.html
    :language: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/Weather.fluid.html

Data From the Database
----------------------

Data does not have to come from a service. This value returns the newest pages:

..  literalinclude:: /Examples/_LatestPages.php
    :language: php
    :caption: EXT:my_extension/Classes/LatestPages.php

..  literalinclude:: /Examples/_LatestPages.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

..  code-block:: html
    :caption: EXT:my_extension/Resources/Private/ContentElements/LatestPages.fluid.html

    <html xmlns:f="http://typo3.org/ns/TYPO3/CMS/Fluid/ViewHelpers" data-namespace-typo3-fluid="true">
    <f:layout name="Default" />

    <f:section name="Main">
        <ul>
            <f:for each="{items}" as="page">
                <li><f:link.page pageUid="{page.uid}">{page.title}</f:link.page></li>
            </f:for>
        </ul>
    </f:section>
    </html>
