# Deferred plugins and integrations

Items here were **not** included in `backend/plugins/` after the migration audit.

| Item | Document |
|------|----------|
| Bootstrap 3 theme | [bootstrap3.md](./bootstrap3.md) |
| Editing core `indexJournal.tpl` instead of using `reactJournalHome` | Replaced by `backend/plugins/generic/reactJournalHome/` |

Legacy OJS trees that used to live at the repo root (`ojs/`, `ojs-3.4.0-10/`) were removed during handoff cleanup. All supported code is under **`backend/`**.
