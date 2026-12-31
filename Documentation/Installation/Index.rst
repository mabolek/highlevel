..  include:: /Includes.rst.txt

..  _installation:

============
Installation
============

Requirements
------------

*   TYPO3 v14.3.11 or later
*   PHP 8.2 or later
*   For dashboard widgets: :composer:`typo3/cms-dashboard`
*   For files and folders: :composer:`typo3/cms-filelist`
*   For content elements: :composer:`typo3/cms-fluid-styled-content` or a site package that provides
    :typoscript:`lib.contentElement`

Install Highlevel
-----------------

The prototype is not on Packagist. Copy it to the :path:`packages/` folder of your project and make sure that the
:file:`composer.json` of the project knows the folder:

..  code-block:: json
    :caption: composer.json of the project

    {
        "repositories": [
            { "type": "path", "url": "packages/*" }
        ]
    }

Then run:

..  code-block:: bash

    ddev composer require mabolek/highlevel:@dev
    ddev typo3 extension:setup
    ddev typo3 cache:flush

..  important::
    :bash:`extension:setup` creates the table for the ``highlevel`` cache. Without it, flushing the caches fails.

..  _prepare-extension:

Prepare Your Extension
----------------------

Your extension must require Highlevel in its :file:`composer.json`. This is how Highlevel finds it:

..  code-block:: json
    :caption: EXT:my_extension/composer.json

    {
        "name": "my-vendor/my-extension",
        "type": "typo3-cms-extension",
        "require": {
            "mabolek/highlevel": "@dev",
            "typo3/cms-core": "^14.3"
        },
        "autoload": {
            "psr-4": {
                "MyVendor\\MyExtension\\": "Classes/"
            }
        },
        "extra": {
            "typo3/cms": {
                "extension-key": "my_extension"
            }
        }
    }

You do not need a :file:`Configuration/Services.yaml`. Highlevel registers the classes of your extension if there is
none. If your extension has one, it must contain :yaml:`autoconfigure: true`, or the PHP attributes are not found.

After Every Change
------------------

Flush the caches after you change

*   :file:`Configuration/Highlevel.yaml`,
*   a PHP attribute, or the constructor or :php:`__invoke()` method of a class that uses one, or
*   an extension setting that contains the target fields of a button.

..  code-block:: bash

    ddev typo3 cache:flush

Classic Mode
------------

Highlevel also works without Composer. Copy the extensions to :path:`typo3conf/ext/` and activate Highlevel first, in
the Extension Manager or on the command line:

..  code-block:: bash

    ddev typo3 extension:activate highlevel
    ddev typo3 extension:activate my_extension
    ddev typo3 cache:flush

Your extension needs the same :file:`composer.json` as above, because TYPO3 v14 and Highlevel both read it.
