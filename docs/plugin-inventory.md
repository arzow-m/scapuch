# Custom OJS plugins (reference)

All custom plugins live in **`backend/plugins/generic/`** and are symlinked into **`backend/ojs/plugins/generic/`**.

| Plugin | Purpose | Database | Status |
|--------|---------|----------|--------|
| **authorResponse** | “Request Author Response” editor decision; stores author replies in `author_form_responses`. | Custom table via `InstallAuthorFormResponsesTable` | Migrated; migration fixed to match DAO |
| **prefilledReviewForm** | Prefill review forms from a prior review round (extends core review form DAOs). | Core OJS tables only | Migrated; needs workflow QA |
| **sliderItemType** | Adds “slider” review form element type (key `7`). | Core OJS tables only | Migrated; needs workflow QA |
| **reactJournalHome** | Serves React homepage; overrides journal index template via plugin hook. | None | Migrated; build from `frontend/` |
| **reviewPDFGenerator** | Backend JS for review PDF generation. | None | Stock OJS 3.4 plugin in `backend/ojs/plugins/generic/` |

Deferred items are documented in **`docs/deferred-plugins/`**.
