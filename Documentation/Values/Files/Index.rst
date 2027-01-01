..  include:: /Includes.rst.txt

..  _files-and-images:

================
Files and Images
================

Buttons can create files, for example with an image from an AI service. There is also a value that makes images smaller
before you send them somewhere.

..  contents::
    :local:

..  _resize-images:

Make Images Smaller
-------------------

Photos are often larger than a service accepts, and sending them takes time. :yaml:`!ResizeImage` makes the image fit into a
width and a height:

..  code-block:: yaml

    value: !Steps
      - !FileContent
      - !ResizeImage { maxWidth: 1500, maxHeight: 1500 }
      - !Base64Encode
      - !JsonRequest
        method: POST
        url: 'https://api.example.com/describe'
        json: { image: !Previous }
        responsePath: text

*   The file itself is not changed.
*   The proportions stay the same. An image that already fits is sent as it is.
*   Photos that a camera has marked as rotated are turned the right way.
*   Set ``format`` if the service only accepts certain formats.
*   TYPO3 resizes the image, so its settings for image processing apply.
*   SVG files have no fixed size. Set ``format``, for example to ``png``, to convert them.

..  _save-files:

Save a File
-----------

:yaml:`!SaveFile` creates a file and returns it. This button generates an image for a content element:

..  literalinclude:: /Examples/_GenerateImage.yaml
    :language: yaml
    :caption: EXT:my_extension/Configuration/Highlevel.yaml

The service in this example returns the image as Base64 text. If it returns an address instead, get the image with
:yaml:`!HttpRequest`. If it answers with the image itself, you only need that one request:

..  code-block:: yaml

    value: !Steps
      - !JsonRequest
        method: POST
        url: 'https://ai.example.com/images'
        json: { prompt: !Input { name: prompt } }
        responsePath: data.0.url
      - !HttpRequest { url: !Previous }
      - !SaveFile { name: !Input { name: prompt } }

What happens with the file depends on the button:

..  list-table::
    :header-rows: 1
    :widths: 45 55

    *   -   Button
        -   What happens
    *   -   Field button on a field for files
        -   The file is added to the form. The editor decides whether to save it.
    *   -   Record button with such a field in ``field``
        -   The file is added to the record, and the record is saved.
    *   -   Folder button, or a button without ``field``
        -   The file is saved, and the editor sees its name.

Existing files are never replaced. If the name is taken, the new file gets a number. The type of the file and the maximum
number of files in the field are checked.

..  _file-folder:

The Folder
----------

Without ``folder``, the file goes into:

*   the folder, for a folder button
*   the folder of the file, for a button that belongs to a file
*   the folder for uploads of the editor, for all other buttons

The editor must be allowed to add files there. This is checked before any service is asked, so nobody pays for an image that
cannot be saved.

If an editor generates an image and then closes the form without saving, the file stays in the folder, as with an upload.

..  _files-in-php:

In PHP
------

The :php:`__invoke()` method of a button can return a :php:`TYPO3\CMS\Core\Resource\File`. To create one, inject
:php:`FileWriter`:

..  literalinclude:: /Examples/_AddChart.php
    :language: php
    :caption: EXT:my_extension/Classes/AddChart.php

Images From Other Websites
--------------------------

..  important::
    Check the rules of the service before you save its images. A technical way to download them is not a permission.

Some image services do not allow it. For example, the
`guidelines of the Unsplash API <https://help.unsplash.com/api-guidelines/guideline-hotlinking-images>`__ require that images are
loaded directly from Unsplash, so a copy in TYPO3 needs a separate agreement with them.

Never let editors enter the address for a request. The request comes from your server, so somebody could use it to
reach systems in your internal network. Let the address come from a service you trust.
