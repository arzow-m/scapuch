# Review Journal (Scapuch) — Student handoff

Open Journal Systems **3.4** powers submission, peer review, and publishing. A **React** app replaces the public journal homepage. Custom PHP **plugins** extend review workflows without editing OJS core.

This README is the starting point for onboarding. Everything you need to run and extend the project lives under **`backend/`**, **`frontend/`**, and **`docs/`**.

---

## Repository map

```
review_journal/
├── backend/          # OJS installation + custom plugins + Material theme
├── frontend/         # React journal homepage (Vite + Tailwind)
├── docs/             # Plugin notes and deferred work
├── .env.example      # Suggested local values (OJS still uses config.inc.php)
├── .gitignore
└── README.md         # This file
```

Legacy copies of OJS (`ojs/`, `ojs-3.4.0-10/`, tarballs, private file trees) were **removed** from this repo to avoid confusion. Use **`backend/`** only.

---

### `backend/`

The full stack backend. See also **`backend/README.md`** for symlink details.

| Path | What it is |
|------|------------|
| **`backend/ojs/`** | Vanilla **OJS 3.4** application (PKP). Includes stock plugins, `lib/pkp/`, templates, and installer. **Do not edit core** unless you have a strong reason—prefer plugins. |
| **`backend/plugins/generic/`** | **Canonical copies** of custom plugins. This is where you edit plugin code. |
| **`backend/themes/material/`** | **Material** theme (from PKP). Journal appearance when Material is enabled in OJS. |

**Symlinks** (already set up):

- `backend/ojs/plugins/generic/{authorResponse,prefilledReviewForm,sliderItemType,reactJournalHome}` → `../../../plugins/generic/…`
- `backend/ojs/plugins/themes/material` → `../../../themes/material`

Custom plugins in `backend/plugins/generic/`:

| Folder | Role |
|--------|------|
| `authorResponse/` | Editor decision + storage for author responses to reviews |
| `prefilledReviewForm/` | Copy answers from a previous review round into a new form |
| `sliderItemType/` | Slider control as a review form question type |
| `reactJournalHome/` | Loads the React build on the journal index page |

Stock plugin **`reviewPDFGenerator`** lives only under `backend/ojs/plugins/generic/` (ships with OJS).

**Not in git (create locally):**

- `backend/ojs/config.inc.php` — copy from `config.TEMPLATE.inc.php`
- `backend/ojs/cache/`, `backend/ojs/files/` — runtime data

---

### `frontend/`

React **single-page UI** for the journal **homepage** (Current issue, Archives, About). It does **not** replace the OJS editorial dashboard or submission forms.

**How it connects to OJS**

1. OJS enables the **`reactJournalHome`** plugin.
2. The plugin overrides the Smarty template for `frontend/pages/indexJournal.tpl`.
3. That template outputs `<div id="root">` and sets **`window.__OJS_HOME_DATA__`** (journal name, articles, issue metadata, footer links, etc.).
4. `main.jsx` reads that object, normalizes it, and mounts `<App data={…} />`.
5. Production **`npm run build`** writes bundled assets to  
   `backend/plugins/generic/reactJournalHome/dist/journal-home.js` and `.css`.

**Local dev without OJS:** `npm run dev` serves the app, but you will not have real `__OJS_HOME_DATA__` unless you mock it in `index.html` or run OJS.

#### `frontend/` file breakdown

```
frontend/
├── index.html              # Dev entry; #root mount point
├── package.json            # Scripts: dev, build, lint, preview
├── vite.config.js          # Build → backend/plugins/.../reactJournalHome/dist/
├── tailwind.config.js      # Tailwind content paths (src/**/*.jsx)
├── postcss.config.js       # Tailwind + Autoprefixer
├── eslint.config.js        # ESLint (React hooks, refresh)
├── .gitignore
└── src/
    ├── main.jsx            # createRoot, reads window.__OJS_HOME_DATA__
    ├── App.jsx             # Entire homepage UI + normalizeHomeData()
    ├── App.css             # Minimal app-level styles
    └── index.css           # Tailwind directives + base fonts
```

| File | Responsibility |
|------|----------------|
| **`src/main.jsx`** | Bootstraps React; calls `normalizeHomeData(window.__OJS_HOME_DATA__)` so missing OJS fields get safe defaults. |
| **`src/App.jsx`** | All UI. Exports default `App` and **`normalizeHomeData`** for testing/reuse. |
| **`vite.config.js`** | `outDir` points at the OJS plugin `dist/` folder; renames output to `journal-home.js` / `journal-home.css`. |

**Components inside `App.jsx`** (single file today—fine to split later):

| Component | Tab / area | Behavior |
|-----------|------------|----------|
| `ArticleCard` | Current | Article card with expandable abstract, tags, “Full Text” link |
| `CurrentContent` | Current | Issue banner, article list |
| `ArchivesContent` | Archives | Year accordion, issue links (search UI present, not wired to API) |
| `AboutSection` | About | Scapuch mission copy, scope cards, editorial team grid |
| `Avatar` | Shared | Initials avatar for header / team |
| `App` (default) | Shell | Sticky header, tab nav, hero (Current only), footer |

**Data shape:** OJS injects JSON via Smarty in  
`backend/plugins/generic/reactJournalHome/templates/frontend/pages/indexJournal.tpl`.  
`normalizeHomeData()` in `App.jsx` maps that payload to props (`siteName`, `hero`, `articles`, `archives`, `about`, `footer`, etc.).

**Styling:** Tailwind utility classes in JSX; accent color indigo/slate; headings use **Playfair Display** via inline `fontFamily` in places.

---

### `docs/`

| Path | Contents |
|------|----------|
| **`docs/plugin-inventory.md`** | Short table of custom plugins and migration status |
| **`docs/deferred-plugins/`** | Work intentionally not shipped (e.g. Bootstrap 3 theme, old core-template approach) |

---

### Root files

| File | Purpose |
|------|---------|
| **`.env.example`** | Human-readable DB/URL placeholders—copy values into `backend/ojs/config.inc.php` (OJS does not read `.env` natively). |
| **`.gitignore`** | Excludes `node_modules`, OJS config/cache/files, build output |

---

## Quick start

### 1. OJS

```bash
cd backend/ojs
cp config.TEMPLATE.inc.php config.inc.php
# Edit config.inc.php: [database] and [general] base_url (see .env.example)
php -S localhost:8888
```

Open the installer in the browser, create an **empty** database, finish setup.

### 2. Enable plugins

**Settings → Website → Plugins** — enable:

- Author Response  
- Prefilled Review Form  
- Slider Item Type  
- React journal homepage  

### 3. Frontend build

```bash
npm --prefix frontend install
npm --prefix frontend run build
```

Reload the journal homepage; confirm `journal-home.js` loads from  
`/plugins/generic/reactJournalHome/dist/`.

### 4. Theme (optional)

**Settings → Website → Appearance** — enable **Material** theme (`backend/themes/material`).

---

## Next steps for the next student

Prioritized work the previous team did **not** finish. Tackle in roughly this order.

### A. Verify the backend (high priority)

1. **Fresh install test** — Empty DB, run installer, enable all four custom plugins, confirm no PHP errors in `backend/ojs/cache/fc-*` or server log.
2. **`authorResponse`** — Submit a paper through external review; trigger **Request Author Response**; confirm rows in `author_form_responses` after plugin install migration runs.
3. **`prefilledReviewForm`** — Create two review rounds; link forms; confirm reviewer sees prefilled answers where configured.
4. **`sliderItemType`** — Add a slider element to a review form; complete a review; confirm values save and display.
5. **`reviewPDFGenerator`** — Enable stock plugin; exercise review PDF flow in the editorial UI.

Document any failures in `docs/` with steps to reproduce.

### B. Homepage and frontend (medium priority)

1. **Archives tab** — Today only the current issue is passed from Smarty. Extend the plugin template (or a new API) to list real archive years/issues instead of placeholder UI.
2. **Search on Archives** — Input is visual only; wire to OJS search or a custom endpoint.
3. **About → Editorial team** — `teamMembers` is empty in the Smarty payload; populate from OJS editorial roles or a settings plugin.
4. **Split `App.jsx`** — As features grow, move `ArticleCard`, `CurrentContent`, etc. into `src/components/`.
5. **API instead of inline JSON** — Long term, replace `window.__OJS_HOME_DATA__` with PKP REST API calls so the same React app can run on a separate dev server with real data.

### C. Integration and ops (medium priority)

1. **Production deploy** — Apache/Nginx docroot → `backend/ojs`, `files_dir` and `public_files_dir` outside web root per OJS docs.
2. **Upgrade path** — Before upgrading OJS, diff `ReviewFormDAO` / hooks used by `prefilledReviewForm` and `sliderItemType` against the new PKP version.
3. **CI** — Optional: `npm run lint` + `npm run build` + `php -l` on plugin entrypoints on each PR.

### D. Content and product (ongoing)

1. Align **About** copy and scope cards with final journal policy (some text is still generic placeholder).
2. Decide whether **Material** or **default** theme is primary; remove unused theme assets if one is dropped.
3. Review **`docs/deferred-plugins/`** before adding Bootstrap 3 or other legacy pieces.

### E. What not to do

- Do not commit `config.inc.php`, database passwords, or `files/` / `cache/`.
- Do not copy whole OJS trees back into the repo root—keep one core under `backend/ojs/`.
- Do not edit `backend/ojs/templates/` for the homepage; use **`reactJournalHome`** instead.

---

## Getting help

- OJS 3.4 docs: [https://docs.pkp.sfu.ca/](https://docs.pkp.sfu.ca/)
- Plugin inventory: `docs/plugin-inventory.md`
- Symlink layout: `backend/README.md`
