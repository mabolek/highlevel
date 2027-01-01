..  include:: /Includes.rst.txt

..  _security:

========
Security
========

API Keys
--------

Never write keys in YAML or PHP files. Use :ref:`!Setting <yaml-setting>`, and set the value with an environment variable
on the server.

Send keys in ``headers`` if the service allows it. Addresses often end up in logs, also in those of the service.
Requests in YAML, :php:`JsonClient`, :php:`XmlClient`, and :php:`HttpClient` never show or log the address if a service cannot be reached. If you use another
HTTP client in a PHP class, its exceptions usually contain the address, and it is then in the TYPO3 log.

Data From Services
------------------

Treat everything from a service like input from a stranger:

*   Fluid escapes values. Do not use :html:`<f:format.raw>`. If the service sends HTML that you want to show, use
    :html:`<f:sanitize.html>`.
*   Check addresses before you use them in a link. An address that starts with ``javascript:`` runs code when a visitor
    clicks it, and escaping does not prevent that.

Input From Visitors
-------------------

Visitors only control the identifier of an item. TYPO3 checks the ``cHash``, so they cannot simply invent one. Still,
always use ``urlVariables`` for it, and never put it in an address yourself without encoding it.

Text Is Never Evaluated
-----------------------

Texts come from editors and services, so none of the values look for markers or code in them. :yaml:`!TextTemplate` only
fills in the template that you write, and never what it has filled in. This is why there is no
replacement for ``insertData`` and ``dataWrap`` from stdWrap: somebody could enter ``{DB:be_users:1:password}`` and get the
password hash of a backend user. Keep it that way in :ref:`your own values <own-values>`.

What Leaves Your Server
-----------------------

Integrations can send texts, images, and input to other companies. Make sure that this is covered by your
privacy policy and your contracts with the service.

What Is Stored
--------------

The ``highlevel`` cache contains the responses of services without encryption. This includes access tokens if you cache
the token request.
