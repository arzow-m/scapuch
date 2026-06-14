# Deferred: Bootstrap 3 theme (`plugins/themes/bootstrap3`)

## What it is

An optional OJS theme using Bootstrap 3. It appeared only under the legacy modified tree (`ojs/plugins/themes/bootstrap3`), not as a custom journal feature.

## Why it was deferred

- The target stack uses **Material** (`backend/themes/material`) plus the **React** homepage plugin.
- Shipping multiple overlapping themes increases maintenance without a stated requirement.

## What would be needed to restore it

1. Obtain the Bootstrap 3 theme from [PKP’s plugin gallery](https://github.com/pkp/ojs) or an older OJS install.
2. Place it under `backend/ojs/plugins/themes/bootstrap3` (or symlink from `backend/themes/`).
3. Enable it under **Settings → Website → Appearance** and regression-test all journal pages.
