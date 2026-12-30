[![Varbase](https://raw.githubusercontent.com/Vardot/varbase/11.0.x/images/varbase-logo.png)](https://www.drupal.org/project/varbase)

# Varbase Components
[![pipeline status](https://git.drupalcode.org/project/varbase_components/badges/4.1.x/pipeline.svg)](https://git.drupalcode.org/project/varbase_components/-/pipelines)
[![Varbase Components](https://img.shields.io/badge/Varbase%20Components-4.0.0-0d6efc?labelColor=001d38&style=flat-square)](https://git.drupalcode.org/project/varbase_components/-/pipelines?ref=4.0.0)
[![Automated Functional Testing](https://git.drupalcode.org/project/varbase_project/badges/11.0.x/pipeline.svg)](https://git.drupalcode.org/project/varbase_project/-/pipelines)
---

> **4.1.x is the Drupal 12 line** (`4.1.x-dev`, no release yet). It supports
> Drupal 12 only. Drupal 11 sites update to 4.0.x first, upgrade to Drupal 12,
> then move to 4.1.x.

This is the components handler module with components helper, theme switcher for components in [Varbase](https://www.drupal.org/project/varbase).

## Form errors

The [Inline Form Errors](https://www.drupal.org/docs/8/core/modules/inline-form-errors/inline-form-errors-module-overview)
module of Drupal core shows every error at its field, and adds a message that lists all of them. A theme or a module can
leave this message out for a form:

```php
$form['#disable_inline_form_errors_summary'] = TRUE;
```

An error that no field shows is still a message: at the start of a webform, or where the page shows its messages.
