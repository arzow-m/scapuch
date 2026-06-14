# Backend

OJS and custom extensions for this project.

| Path | Purpose |
|------|---------|
| `ojs/` | OJS 3.4 core — run the web server from here |
| `plugins/generic/` | Edit custom plugins here |
| `themes/material/` | Material theme source |

Custom plugins are **symlinked** into `ojs/plugins/generic/` so the core tree stays vanilla. If symlinks break after a clone (common on Windows), recreate them:

```bash
cd backend/ojs/plugins/generic
ln -sf ../../../plugins/generic/authorResponse authorResponse
ln -sf ../../../plugins/generic/prefilledReviewForm prefilledReviewForm
ln -sf ../../../plugins/generic/sliderItemType sliderItemType
ln -sf ../../../plugins/generic/reactJournalHome reactJournalHome

cd ../themes
ln -sf ../../../themes/material material
```

Full setup and plugin descriptions: **`../README.md`** (repository root).
