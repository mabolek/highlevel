# Highlevel

Build TYPO3 integrations from a single file. A PHP class with an attribute, or a few lines of YAML, adds buttons and texts to backend forms, buttons to lists and context menus, dashboard widgets, and content elements with data from a web service.

```yaml
# Configuration/Highlevel.yaml in your extension
integrations:
  upperCase: !FieldButton
    field: tt_content.header
    label: 'Convert to Uppercase'
    value: !ChangeCase { value: !FieldValue, to: upper }
```

This is a prototype for TYPO3 v14.3.11 or later. The full documentation with examples is in the [Documentation](Documentation/Index.rst) folder.

## Use a Button for Many Records

```bash
ddev typo3 highlevel:button:list
ddev typo3 highlevel:button:run <button> <table.field> --dry-run
```

## Run the Tests

```bash
ddev start
ddev composer install

# All static checks
ddev composer ci:static

# Tests
ddev composer ci:tests:unit
ddev composer ci:tests:functional

# Fix formatting automatically
ddev composer fix:php
```

The functional tests use SQLite and need no database server. They never contact a real web service: all answers come from the `highlevel_test` fixture extension in `Tests/Functional/Fixtures/Extensions`.

GitHub Actions runs the same commands for every pull request, with different versions of PHP, different databases, and both the highest and lowest versions of the dependencies.
