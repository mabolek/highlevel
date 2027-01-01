..  include:: /Includes.rst.txt

..  _troubleshooting:

===============
Troubleshooting
===============

Messages When Flushing the Cache
--------------------------------

..  list-table::
    :header-rows: 1
    :widths: 40 60

    *   -   Message
        -   Solution
    *   -   Unknown key "…"
        -   Only ``values`` and ``integrations`` are allowed at the top level.
    *   -   "!…" is not an integration
        -   The tag is misspelled, or it is a :ref:`value <values>` and belongs in ``value``. The message lists all kinds of integrations.
    *   -   Unknown value "!…"
        -   The name is misspelled, or the extension that provides the value is not installed. The message lists all available names.
    *   -   "!…" has no "…"
        -   The key below a tag is misspelled. The message lists the available ones.
    *   -   "!…" needs …, but gets …
        -   The value has the wrong type. For example, use :yaml:`!FileContent` to turn a file into text, or :yaml:`!Extract` to get a text from a list.
    *   -   Unknown named parameter $…
        -   A key of the integration itself is misspelled, or it belongs to another kind. For example, ``pagination`` is only for lists.
    *   -   "!…" needs "…"
        -   A required argument is missing. See the :ref:`yaml-reference`.
    *   -   "!…" needs a "value"
        -   Outside of steps, there is no previous result. Add ``value``.
    *   -   "!Translatable" needs a text that starts with "LLL:" …
        -   There is no label below the tag. Remove the tag, or check the spelling of the label.
    *   -   "…" of "!…" cannot be a label
        -   Names, paths, and patterns are the same in every language. In your own class, use the type :php:`string|ValueProvider`.
    *   -   "!…" cannot be used here
        -   For example, :yaml:`!SaveFile` only works for buttons, and :yaml:`!FieldValue` only for fields and buttons.
    *   -   "!Input" cannot be used here without "fields"
        -   Add ``fields`` to the button, with one entry for each :yaml:`!Input`.
    *   -   Field "…" cannot have "…" here
        -   The fields of buttons and widgets have fewer options than the ones of content elements. The message lists them.
    *   -   "!If" needs "else", because it is not in "!Steps"
        -   Add ``else``, or :yaml:`else: !StopQuietly` to do nothing. The same applies to ``default`` in :yaml:`!Switch`.
    *   -   Step … always stops, so the steps after it are never used
        -   Put the stop into an :yaml:`!If`, or move it to the end.
    *   -   Step … does not use the result of step …
        -   Add :yaml:`!Previous` where the result belongs, or remove the step before.
    *   -   "…" of "!…" must be one of: …
        -   The option is misspelled. The message lists all of them.
    *   -   "!JsonRequest" with "data" also needs a "method"
        -   GET requests do not send data. Add :yaml:`method: POST`, or use ``query``.
    *   -   "!PageNumber" and "!PageOffset" load a part of the list …
        -   Tell Highlevel where the ``items`` and the ``total`` are in the response.
    *   -   With "total", the list never contains all items …
        -   Add ``value`` to ``singleView``, so that every item can be found.
    *   -   A cache needs a "lifetime" in seconds
        -   Write :yaml:`cache: { lifetime: 900 }`, not :yaml:`cache: 900`.
    *   -   … expects "table.field" targets
        -   Check the field names, also in the extension settings.
    *   -   "field" must be the name of one field without the table …
        -   For media and record buttons, write :yaml:`field: alternative` instead of :yaml:`field: sys_file_metadata.alternative`. The table is already clear.
    *   -   The name is already used in …
        -   Another value has the same name, in YAML or in PHP. Rename one of them.
    *   -   The values use each other in a circle …
        -   Follow the names in the message, and take one of them out.
    *   -   "!…" stands for "!Steps" and therefore takes no arguments
        -   Write the steps out, or use a PHP class.
    *   -   "!Cache" cannot remember a file
        -   Put :yaml:`!FileContent` before it, or leave the cache out.
    *   -   … must implement ValueProvider or ValueTransformer
        -   See :ref:`own-values`.
    *   -   Both … and … use #[YamlValue(…)]
        -   Two extensions use the same name. Rename one of them.
    *   -   no such table: cache_highlevel
        -   Run :bash:`ddev typo3 extension:setup`.

The Field Button Is Not There
-----------------------------

*   Did you flush the caches?
*   Does your extension :ref:`require Highlevel in its composer.json <prepare-extension>`?
*   Does the field exist? Unknown fields are ignored.
*   Is it a rich text or read-only field? They cannot have buttons.
*   Does your extension have a :file:`Services.yaml` without :yaml:`autoconfigure: true`?

The Media or Record Button Is Not There
---------------------------------------

*   In the tiles view of the Media module, files have no buttons. Use the context menu.
*   Does the record have the field? For example, only some types of content elements have ``bodytext``.
*   Does the file have one of the ``fileExtensions``?
*   May the user edit the record and the field? Administrators can always see all buttons.

The File Is Not Saved
---------------------

*   "You cannot add files to the folder": The editor needs write access to the folder, also if it is in ``folder``.
*   "There is no folder for uploads": The editor has no file mount. Set ``folder``, or give the editor one.
*   "The text is not encoded with Base64": The service probably returned an address or the file itself. Use :yaml:`!HttpRequest`.
*   "TYPO3 could not resize the image": The file is not an image, or image processing does not work. You can check that in
    :guilabel:`Admin Tools > Environment`.
*   Does the field allow this type of file, and is there room for one more?

The Content Element Stays Empty
-------------------------------

*   Does the template use the right variable? Lists are in ``{items}``, single items in ``{item}``.
*   Is ``{error}`` set? The reason is in the TYPO3 log.
*   "The answer of the service is not JSON" in the log means that the service sent something else, such as an HTML page.
*   "The value must be a list. Is "responsePath" missing?" in the log means that the list is deeper in the response.
*   Does the service expect another method than GET?

The Element Is Not Rendered at All
----------------------------------

Highlevel builds on :typoscript:`lib.contentElement`. Install Fluid Styled Content and add its site set to your site, or
define :typoscript:`lib.contentElement` in your site package.

Known Limitations
-----------------

*   Lists have no search or sitemap.
*   If a page contains two lists with pagination, opening another page of one list resets the other.
*   Pagination needs the number of all items. Services that only say whether there are more need a PHP class.
*   Buttons do not work in rich text fields.
*   There is no locking when cached data expires.
