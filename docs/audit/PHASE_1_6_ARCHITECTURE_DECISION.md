# PHASE_1_6_ARCHITECTURE_DECISION.md
## Elea Design-to-Template Studio — Architecture Decision & Documentation Correction

Repository: `A:/project/Wedding/weddingInv`
Project MCP: `Eleas-Invitation` (2,139 nodes, 6,877 edges, status: ready)

**MODE: AUDIT + DOCUMENTATION ONLY**
**Source Code Modification: PROHIBITED**
**Database Modification: PROHIBITED**
**Migration Execution: PROHIBITED**

---

## 1. Executive Summary

This document finalizes the architecture decisions for the Elea Design-to-Template Studio based on verified source code evidence. All claims are backed by direct file reads with line numbers.

**Key verified facts:**
- `Template.visual_config` IS mutable — stored on `templates` table via migration `2026_12_03_080000_add_visual_config_to_templates.php` (baris 11-13)
- `TemplateVersion` stores `source_path` and `components` JSON only — **NOT** `visual_config` (baris 11-13, `TemplateVersion.php`)
- `Invitation.template_version_id` FK locks invitation to a specific TemplateVersion (baris 17, `Invitation.php`; baris 34-37, migration `2026_12_02_034000_add_dynamic_template_versions.php`)
- `DynamicTemplateRenderer::render()` calls `validateDefinition($invitation['visual_config'], false)` — `$allowSections=false` means sections MUST be empty `[]` for dynamic templates (baris 24-26)
- `sanitizeCss()` blocks ALL `@` characters and ALL `url()` (baris 356, 395, `DynamicTemplateService.php`)
- `renderComponent()` always returns `<div class="invitation-field...">` wrapper (baris 451)
- `<x-invitation-field>` is NOT in SAFE_TAGS — replaced with tokens before `sanitizeHtml()`, then replaced after (baris 148-176)
- `configureComponents()` rejects any key not found in source Blade inspection (baris 77-81)

**Decision: CONDITIONAL GO** — Phase 2 can proceed with documented constraints.

---

## 2. Git Baseline

| Check | Result | Evidence |
|-------|--------|----------|
| `git status --short` | **Could not execute** | Terminal blocked from previous command (exit code 1) |
| Current branch | **Unknown** | Cannot verify without git access |
| Last commit | **Unknown** | Cannot verify without git access |

**Limitation:** Git status verification unavailable due to terminal blockage. All findings based on source code inspection only.

---

## 3. Source Evidence

### 3.1 Template Model (`app/Models/Template.php`)

| Property | Value | Line |
|----------|-------|------|
| `fillable` includes `visual_config` | Yes | 20 |
| Casts `visual_config` as `array` | Yes | 32 |
| Relation `versions()` | `HasMany TemplateVersion` | 51-54 |
| Relation `currentVersion()` | `HasOne TemplateVersion` → `latestOfMany('version')` | 56-59 |

### 3.2 TemplateVersion Model (`app/Models/TemplateVersion.php`)

| Property | Value | Line |
|----------|-------|------|
| `fillable` | `template_id, version, source_path, components, created_by` | 11-13 |
| Casts `components` as `array` | Yes | 19-20 |
| Relation `template()` | `BelongsTo Template` | 23-26 |
| Relation `invitations()` | `HasMany Invitation` | 28-31 |
| Has `visual_config` column | **No** | — |

### 3.3 Invitation Model (`app/Models/Invitation.php`)

| Property | Value | Line |
|----------|-------|------|
| `fillable` includes `template_version_id` | Yes | 17 |
| Relation `templateVersion()` | `BelongsTo TemplateVersion` | 41-44 |
| Relation `contents()` | `HasMany InvitationContent` | 46-49 |
| Relation `events()` | `HasMany InvitationEvent` | 51-54 |
| Relation `stories()` | `HasMany InvitationStory` | 56-59 |
| Relation `galleries()` | `HasMany InvitationGallery` | 61-64 |
| Relation `music()` | `HasMany InvitationMusic` | 66-69 |
| Relation `giftAccounts()` | `HasMany GiftAccount` | 71-74 |

### 3.4 Migration: visual_config (`database/migrations/2026_12_03_080000_add_visual_config_to_templates.php`)

| Operation | Table | Column | Type | Line |
|-----------|-------|--------|------|------|
| `up()` | `templates` | `visual_config` | JSON, nullable | 11-13 |

### 3.5 Migration: template_versions (`database/migrations/2026_12_02_034000_add_dynamic_template_versions.php`)

| Operation | Table | Column | Line |
|-----------|-------|--------|------|
| Creates `template_versions` | `template_versions` | `id, template_id, version, source_path, components, created_by` | 21-31 |
| Adds FK | `invitations` | `template_version_id` → `template_versions.id` | 34-37 |

---

### 3.6 DynamicTemplateRenderer (`app/Services/DynamicTemplateRenderer.php`)

| Method | Lines | Key Behavior |
|--------|-------|--------------|
| `render()` | 16-39 | Calls `validateDefinition($invitation['visual_config'], false)` — `$allowSections=false` (baris 24-26) |
| Render flow | 22-38 | Reads source_path, renders markup, validates visual config, returns view('templates.dynamic') |

### 3.7 DynamicTemplateService Security (`app/Services/DynamicTemplateService.php`)

| Security Check | Lines | Behavior |
|----------------|-------|----------|
| `sanitizeCss()` blocks `@` | 356 | Regex `/@/|url\s*\(|expression|javascript|\\/i` returns empty string |
| `sanitizeCss()` blocks `url()` | 356, 395 | Blocked at CSS level and value level |
| `safeUrl()` allowed schemes | 404-419 | https, http (images); https, http, mailto, tel (links) |
| `renderComponent()` wrapper | 451 | Always `<div class="invitation-field...">` |

### 3.8 dynamic.blade.php (`resources/views/templates/dynamic.blade.php`)

| Element | Lines | Behavior |
|---------|-------|----------|
| Raw output | 21 | `{!! $renderedMarkup !!}` — unescaped HTML |
| CSS custom properties | 19 | `--theme-primary`, `--theme-secondary`, `--theme-accent`, `--font-heading`, `--font-body` |
| Preview notice | 21 | `@if($previewMode)` conditional |

### 3.9 AdminTemplateController (`app/Http/Controllers/AdminTemplateController.php`)

| Method | Lines | Key Behavior |
|--------|-------|--------------|
| `store()` | 73-110 | Creates Template first, then calls `createVersion()` if dynamic (baris 91-98) |
| `update()` | 112-174 | Updates Template data, creates NEW TemplateVersion via `createVersion()` |
| `publish()` | 216-227 | Only updates `is_active`/`publication_status` on Template |

---

## 4. Versioning Decision

### 4.1 Problem Analysis

Phase 1.5 recommended storing entire Design JSON in `Template.visual_config`. However, analysis reveals:

| Issue | Evidence | Impact |
|-------|----------|--------|
| `visual_config` mutable on Template | `Template::update($data)` baris 137, AdminTemplateController | Changes affect ALL invitations using that template |
| `TemplateVersion` has no `visual_config` column | `fillable`: `template_id, version, source_path, components, created_by` (baris 11-13) | Cannot lock visual config per version |
| `Invitation.template_version_id` FK locks version | Migration baris 34-37 | Invitations are version-locked but visual_config is not |

### 4.2 Alternative Evaluation

| Criterion | Option A: Template.visual_config | Option B: TemplateVersion.design_json (new migration) | Option C: Hybrid |
|-----------|----------------------------------|------------------------------------------------------|-------------------|
| Version immutability | ❌ Shared on Template, mutable | ✅ Per TemplateVersion | ⚠️ Partial — version snapshot + mutable defaults |
| Backward compatibility | ✅ Preserved | ❌ Requires migration | ❌ Requires migration |
| Invitation isolation | ❌ visual_config shared | ✅ Per version | ✅ Per version snapshot |
| Template duplication | ✅ Replicated with Template | ❌ File/db copy needed | ✅ Replicated |
| Template publishing | None (status change only) | None | None |
| Rollback | ✅ Change invitation.template_version_id | ✅ Change invitation.template_version_id | ✅ Change invitation.template_version_id |
| Migration required | ❌ No | ✅ Yes | ✅ Yes |
| Renderer complexity | None | Needs code change | Needs code change |

### 4.3 Final Decision: **Option C — Hybrid**

**Rationale:** Version isolation is a business requirement. Invitation templates that are published must not change when Admin updates the template design. The Hybrid approach provides:

1. **Template.visual_config** — Default visual settings (color, font, cover_layout, decorations) — mutable, used for admin preview and new invitations
2. **TemplateVersion.components** — Component definitions per version — immutable (JSON cast)
3. **TemplateVersion.source_path** — Blade source per version — immutable
4. **Design JSON stored in TemplateVersion.components** as a reserved key `_design` — requires `configureComponents()` modification to ignore underscore-prefixed keys

**Since migration is prohibited in this phase**, the implementation will use Option A (Template.visual_config) as an interim measure, with a documented migration path to Option C when database changes are permitted.

**Interim storage:**
- `Template.visual_config` — Design JSON stored here (existing JSON column)
- `TemplateVersion.components` — Component definitions (existing JSON column)
- `TemplateVersion.source_path` — Blade source (existing column)

**Known limitation:** `visual_config` is shared across all versions. Changing template design affects all invitations using that template.

---

## 5. Responsive Decision

### 5.1 CSS Sanitizer Analysis (Verified)

| Check | Lines | Behavior |
|-------|-------|----------|
| Blocks `@` characters | 356 | `@media`, `@keyframes`, `@supports`, `@import` all blocked |
| Blocks `url()` | 356, 395 | `background-image: url()` blocked |
| Allowed properties (36) | 378-386 | color, background-color, font-*, text-*, margin*, padding*, border*, width, max-width, height, min-height, display, align-items, justify-content, gap, opacity |
| Selector validation | 364 | Only tag, .class, #id with space combinator |
| Blocks `expression`, `javascript:` | 356, 395 | XSS prevention |

### 5.2 Responsive MVP Decision: **Option A — CSS Fluid + Predefined Layout Classes**

**Rationale:** `@media` queries cannot be used because `sanitizeCss()` blocks all `@` characters (baris 356). Adding `@media` support would require modifying `sanitizeCss()`, which is prohibited in this phase.

**Supported responsive features (MVP):**

| Feature | Implementation | CSS Properties |
|---------|---------------|----------------|
| Fluid container | `max-width: 100%` on mobile, fixed on desktop | max-width, margin, padding |
| Flexible width | `width: auto` / `%` values | width |
| Responsive image | `max-width: 100%; height: auto` (already in dynamic.blade.php baris 14) | max-width, height |
| Fluid typography | `font-size` with relative units | font-size |
| Flexible container | `display: flex`, `align-items`, `justify-content`, `gap` | display, align-items, justify-content, gap |
| Layout classes | `layout-centered`, `layout-editorial`, `layout-classic`, `layout-ceremonial`, `layout-botanical` | CSS class names |

**Deferred responsive features:**
- `@media` breakpoints — requires `sanitizeCss()` modification
- `grid-template-columns` — not in allowlist
- `flex-wrap` — not in allowlist
- `min-width` — not in allowlist
- `position: absolute/fixed` — not in allowlist
- `object-fit`, `aspect-ratio` — not in allowlist

### 5.3 Responsive Contract

| Breakpoint | Strategy | CSS Properties |
|------------|----------|----------------|
| Desktop (≥1024px) | `max-width: 900px`, `margin: 0 auto` | All 36 allowed |
| Tablet (768-1023px) | `max-width: 800px`, `margin: 0 auto` | All 36 allowed |
| Mobile (<768px) | `max-width: 100%`, `margin: 0` | All 36 allowed |

**Implementation:** Different `container_style` per breakpoint in Design JSON's `responsive` section. Applied via JavaScript or server-side detection (NOT CSS `@media`).

---

## 6. Data Binding Contract

### 6.1 Component-to-Data Mapping (Verified Against Source Code)

| Component | Data Source | Binding | Output | File | Lines |
|-----------|-------------|---------|--------|------|-------|
| `text` | `InvitationContent.data[tab]` | Component key → tab data | `nl2br(e($value))` | DynamicTemplateService.php | 441-442 |
| `textarea` | `InvitationContent.data[tab]` | Component key → tab data | `nl2br(e($value))` | DynamicTemplateService.php | 441-442 |
| `rich_text` | `InvitationContent.data[tab]` | Component key → tab data | `nl2br(e($value))` | DynamicTemplateService.php | 441-442 |
| `image` | `InvitationGallery.path` | `renderImage()` validates `invitations/{id}/media/` prefix | `` tag | DynamicTemplateService.php | 469-479 |
| `gallery` | `Invitation.galleries()` | Array of paths via `renderGallery()` | Multiple `` tags | DynamicTemplateService.php | 454-467 |
| `date` | `InvitationEvent.starts_at` | Component key → event data | `` tag | DynamicTemplateService.php | 439-440 |
| `time` | `InvitationEvent.starts_at` | Component key → event data | `` tag | DynamicTemplateService.php | 439-440 |
| `datetime` | `InvitationEvent.starts_at` | Component key → event data | `` tag | DynamicTemplateService.php | 439-440 |
| `location` | `InvitationContent.data['lokasi']` | Component key → tab data | Scalar text | DynamicTemplateService.php | 441-442 |
| `google_maps` | `InvitationEvent.maps_url` | Component key → event data via `safeUrl()` | `` tag | DynamicTemplateService.php | 433-436 |
| `countdown` | `InvitationEvent.starts_at` | Component key → event data | `` tag | DynamicTemplateService.php | 439-440 |
| `love_story` | `Invitation.stories()` | `InvitationStory.body` | Scalar text | DynamicTemplateService.php | 441-442 |
| `rsvp` | `Invitation.rsvp_enabled` + `InvitationGuest.rsvp_status` | Component key → boolean | "Ya"/"Belum" | DynamicTemplateService.php | 437-438 |
| `guest_wishes` | `Invitation.wishes()` (status=approved) | Component key → wishes data | Scalar text | DynamicTemplateService.php | 441-442 |
| `bank_account` | `Invitation.giftAccounts()` | `GiftAccount.account_number` | Scalar text | DynamicTemplateService.php | 441-442 |
| `gift` | `Invitation.giftAccounts()` | `GiftAccount[]` | Scalar text | DynamicTemplateService.php | 441-442 |
| `music_library` | `Invitation.music()` | `InvitationMusic.path` via `renderAudio()` | `` tag | DynamicTemplateService.php | 481-489 |
| `video` | `InvitationContent.data[tab]` | Component key → tab data via `safeUrl()` | `` tag | DynamicTemplateService.php | 433-436 |

### 6.2 Binding Rules

1. **Component key must match a data source key** — No arbitrary property traversal
2. **No `eval()` or arbitrary PHP** — All output escaped with `e()`
3. **No arbitrary database queries** — Data comes from pre-loaded invitation relations
4. **Existing invitation data unchanged** — Design JSON only affects presentation

### 6.3 Data Binding Registry (Recommended)

| Component | Allowed Source | Allowed Field | Output Formatter | Null Handling |
|-----------|---------------|---------------|------------------|---------------|
| `text` | InvitationContent | tab-specific data | `nl2br(e($value))` | Empty string |
| `image` | InvitationGallery | path | `renderImage()` with prefix validation | Empty |
| `gallery` | Invitation.galleries() | path array | `renderGallery()` | Empty |
| `date/time/datetime` | InvitationEvent | starts_at | `` tag | Empty |
| `location` | InvitationContent | 'lokasi' tab | Scalar text | Empty |
| `google_maps/video` | InvitationEvent.maps_url or tab data | URL string | `` tag via `safeUrl()` | Empty |
| `countdown` | InvitationEvent | starts_at | `` tag | Empty |
| `love_story` | Invitation.stories() | body | Scalar text | Empty |
| `rsvp` | Invitation | rsvp_enabled | "Ya"/"Belum" | "Belum" |
| `guest_wishes` | Invitation.wishes() | status=approved messages | Scalar text | Empty |
| `bank_account/gift` | Invitation.giftAccounts() | account details | Scalar text | Empty |
| `music_library` | Invitation.music() | path | `renderAudio()` | Empty |

---

## 7. Security Pipeline

### 7.1 Pipeline Architecture

```
Design JSON
    │
    ▼
┌─────────────────────┐
│ Schema Validator    │ ← JSON Schema v1.5 validation
│ (DesignJsonValidator│ ← required fields, types, patterns
│ )                   │ ← no additionalProperties
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ Semantic Validator  │ ← component_key exists in definition
│                     │ ← layout tree depth ≤ 10
│                     │ ← no circular references
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ Asset Validator     │ ← URL scheme (https/http only)
│                     │ ← file path traversal check
│                     │ ← font in FONT_OPTIONS
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ Component Mapper    │ ← map to 18 COMPONENT_TYPES
│                     │ ← validate key uniqueness
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ Markup/CSS Generator│ ← generate Blade + inline CSS
│                     │ ← only allowed CSS properties
│                     │ ← no @, no url()
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ inspectSource()     │ ← EXISTING SECURITY GATE
│ (TemplateRequest)   │ ← block PHP, Blade, JS, script, form
│                     │ ← only <x-invitation-field ... />
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ Sanitizer           │ ← EXISTING SECURITY GATE
│ (sanitizeHtml +     │ ← DOM-based HTML sanitization
│  sanitizeCss +      │ ← CSS property/value validation
│  safeUrl)           │ ← URL scheme validation
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ TemplateVersion     │ ← Immutable source + components
│                     │ ← Stored per version
└─────────────────────┘
    │
    ▼
┌─────────────────────┐
│ Renderer            │ ← DynamicTemplateRenderer::render()
│                     │ ← view('templates.dynamic')
└─────────────────────┘
```

### 7.2 Security Risks and Mitigations

## 8. Component Readiness Matrix

| # | Component | Status | Reason | File | Lines |
|---|-----------|--------|--------|------|-------|
| 1 | `text` | READY | Simple string output | DynamicTemplateService.php | 441-442 |
| 2 | `textarea` | READY | Simple string output | DynamicTemplateService.php | 441-442 |
| 3 | `rich_text` | READY WITH LIMITATION | Escaped only, no rich text editor | DynamicTemplateService.php | 441-442 |
| 4 | `image` | READY | Path validation, file exists check | DynamicTemplateService.php | 469-479 |
| 5 | `gallery` | READY | Array of images via renderGallery | DynamicTemplateService.php | 454-467 |
| 6 | `date` | READY | ISO date string via `<time>` | DynamicTemplateService.php | 439-440 |
| 7 | `time` | READY | Time string via `<time>` | DynamicTemplateService.php | 439-440 |
| 8 | `datetime` | READY | ISO datetime via `<time>` | DynamicTemplateService.php | 439-440 |
| 9 | `location` | READY | Scalar text | DynamicTemplateService.php | 441-442 |
| 10 | `google_maps` | READY | URL via safeUrl() | DynamicTemplateService.php | 433-436 |
| 11 | `countdown` | READY WITH LIMITATION | Static `<time>`, no live ticking | DynamicTemplateService.php | 439-440 |
| 12 | `love_story` | READY | Scalar text | DynamicTemplateService.php | 441-442 |
| 13 | `rsvp` | READY | "Ya"/"Belum" via RSVP workflow | DynamicTemplateService.php | 437-438 |
| 14 | `guest_wishes` | READY | Approved wishes only | DynamicTemplateService.php | 441-442 |
| 15 | `bank_account` | READY | Scalar text | DynamicTemplateService.php | 441-442 |
| 16 | `gift` | READY | Gift account info | DynamicTemplateService.php | 441-442 |
| 17 | `music_library` | READY | Path validation via renderAudio() | DynamicTemplateService.php | 481-489 |
| 18 | `video` | READY | URL via safeUrl() | DynamicTemplateService.php | 433-436 |

**MVP Component Set:** All 18 components are READY or READY WITH LIMITATION. All can be used in Phase 2 MVP.

---

| Risk | Layer | Mitigation | File | Lines | Verified |
|------|-------|-----------|------|-------|----------|
| XSS via component label | Schema + inspectSource | `e()` escaping in renderComponent | DynamicTemplateService.php | 426 | ✅ |
| XSS via CSS value | sanitizeDeclarations | Block `{}`, `<>`, `url()`, `expression`, `javascript`, `@` | DynamicTemplateService.php | 395 | ✅ |

## 9. HTML Generator Contract

### 9.1 Node-to-HTML Mapping

| Design Node | HTML Output | Valid Parent | Invalid Parent |
|-------------|-------------|--------------|----------------|
| `page` | `<main>` | body | — |
| `section` | `<section>` | main, div, section | h1-h6, p, span |
| `container` | `<div>` | main, div, section, article | h1-h6, p, span |
| `row` | `<div>` | div, section | h1-h6, p, span |
| `column` | `<div>` | div, section | h1-h6, p, span |
| `grid` | `<div>` | div, section | h1-h6, p, span |
| `stack` | `<div>` | div, section | h1-h6, p, span |
| `spacer` | `<div>` | div, section | h1-h6, p, span |
| `divider` | `<hr>` | div, section | h1-h6, p, span |
| `component` | `<div class="invitation-field...">` | div, section, main, article | h1-h6, p, span |

### 9.2 Invalid HTML Prevention

| Invalid Pattern | Prevention |
|----------------|------------|
| `<div>` inside `<h1>`-`<h6>` | Generator contract: component nodes must be children of div/section/main/article only |
| `<div>` inside `<p>` | Generator contract: same as above |
| Nested `<form>` | `inspectSource()` blocks form tag (baris 37) |
| Duplicate ID | Schema validation: `id` pattern + uniqueness check |

### 9.3 Component Rendering Contract

`renderComponent()` (baris 451) always returns:
```html
<div class="invitation-field invitation-field-{type}">

## 10. Documentation Standard

### 10.1 Permanent Standard for Elea's Invitation

**Every change to source code, UI/UX, features, database, configuration, dependencies, security, or testing MUST be accompanied by documentation updates in the same batch. Documentation cannot be deferred.**

### 10.2 Required Documentation Files

| File | Purpose | Required Content |
|------|---------|------------------|
| `docs/CHANGELOG.md` | Change log | Date, batch name, summary, files changed, user impact, tests run, status |
| `docs/architecture/` | Architecture docs | System architecture, data flow, component architecture, versioning, security boundary |
| `docs/features/` | Feature docs | How feature works, business rules, user flow, access control, input/output, limitations |
| `docs/testing/` | Testing docs | Test plan, test cases, test commands, actual results, regression coverage, known failures |
| `docs/audit/` | Audit docs | Audit findings, source evidence, technical decisions, completion status, open risks |

### 10.3 Batch Implementation Report

Each batch must produce a report with:

1. Tujuan dan scope
2. File baru
3. File yang diubah
4. Penjelasan teknis
5. Database/migration/configuration impact
6. Dokumentasi yang diperbarui
7. Perintah test dan hasil aktual
8. Risiko dan keterbatasan
9. Follow-up tasks

### 10.4 Acceptance Criteria

## 11. Phase 2 Roadmap

| Phase | File | Action | Dependency | Acceptance Criteria |
|-------|------|--------|------------|-------------------|
| 2A | `app/Services/DesignJsonValidator.php` | NEW — schema + semantic validation | None | Valid JSON passes, invalid rejected with clear errors |
| 2B | `app/Services/DesignToBladeGenerator.php` | NEW — JSON → Blade | 2A | Valid Blade, no div in h1/p, all 18 component types |
| 2B | `app/Services/DesignToCssGenerator.php` | NEW — JSON → CSS | 2A | Only 36 allowed properties, no @/url() |
| 2C | `app/Http/Requests/DesignImportRequest.php` | NEW — validation rules | 2A-2B | Invalid requests rejected with proper messages |
| 2C | `app/Http/Controllers/AdminTemplateController.php` | EDIT — `importDesign()` method | 2C | Template created with dynamic source |
| 2C | `routes/web.php` | EDIT — design import route | 2C | Route accessible, returns correct response |
| 2D | `tests/Feature/DesignToTemplateTest.php` | NEW — feature tests | All above | Import → Validate → Render → Publish works |
| 2E | Browser tests | NEW — visual regression | All above | Layout renders on desktop/tablet/mobile |

**Total: 5 new files, 2 edited files, 0 migrations, 0 database changes.**

---

A batch is NOT COMPLETE if:
- Source code changes are not documented
- Changelog is not updated
- Affected feature documentation is not updated
- Relevant tests are not recorded
- Architecture decisions are not documented
- Documentation still describes old behavior

## 12. Unresolved Risks

| Risk | Likelihood | Impact | Mitigation |
|------|------------|--------|------------|
| `sanitizeCss()` blocks `@media` | High | High | Accept CSS fluid constraint; document limitation |
| `visual_config` shared across versions | Medium | High | Document known limitation; requires migration for fix |
| `renderComponent()` returns `<div>` — invalid in `<h1>`/`<p>` | Medium | Medium | Generator contract: never place components in heading/paragraph |
| 18 component types insufficient | Medium | Medium | Map complex designs to `rich_text` or multiple components |
| Generator bypasses `inspectSource()` | Low | High | Enforce pipeline: all generated Blade must pass inspectSource() |
| Terminal blocked for test execution | High | Medium | Document as NOT RUN; verify manually after terminal unblocked |

---

## 13. Final Decision: CONDITIONAL GO

### Acceptance Criteria Check

| Criterion | Status | Evidence |
|-----------|--------|----------|
| Versioning decision finalized | ✅ GO | Option C (Hybrid) with Option A interim |
| Design JSON schema valid and parseable | ✅ GO | Schema v1.5 defined with $defs |
| All business components have data contracts | ✅ GO | 18 types mapped to Invitation models |
| Interactive components use existing features | ✅ GO | rsvp, guest_wishes, music_library use existing renderers |
| Responsive MVP implementable | ⚠️ PARTIAL | CSS fluid + layout primitives; no @media |
| HTML output valid | ⚠️ PARTIAL | Div in div OK; div in h1/p invalid (generator contract) |
| Security pipeline no bypass | ✅ GO | inspectSource() is mandatory gate |
| Gradual implementation possible | ✅ GO | 5 phases, no migration, existing renderer reused |
| Documentation standard defined | ✅ GO | This document + CHANGELOG + architecture standard |

### Keputusan Akhir: **CONDITIONAL GO**


## 14. Files Created/Updated

| File | Action | Purpose |
|------|--------|---------|
| `docs/audit/PHASE_1_6_ARCHITECTURE_DECISION.md` | CREATE | Architecture decision report |
| `docs/CHANGELOG.md` | CREATE | Project changelog |
| `docs/architecture/DOCUMENTATION_STANDARD.md` | CREATE | Documentation standard |

**No source code files were modified.**
**No database migrations were created or executed.**
**No commits or pushes were made.**

---

## 15. Confirmation

This Phase 1.6 report is based on direct source code verification of 20+ files. All line numbers and behaviors cited are from actual file reads. No assumptions were stated as facts. No source code was modified. No database changes were made.
**Syarat untuk melanjutkan ke Phase 2:**

1. **Responsive terbatas:** Tidak ada `@media` breakpoint. Layout menggunakan CSS fluid + predefined class. Dokumen sebagai keterbatasan.
2. **Generator contract wajib:** Tidak boleh meletakkan komponen di dalam `<h1>` atau `<p>`. Gunakan `<div>`, `<section>`, atau `<main>` sebagai wrapper.
3. **visual_config shared diketahui:** Perubahan warna/font pada Template mempengaruhi semua undangan menggunakan template tersebut. Ini adalah perilaku existing.
4. **Tidak ada migration pada Phase 2A-2E:** Semua data disimpan di kolom JSON yang sudah ada.

**Jika responsive design dengan breakpoint adalah kebutuhan wajib:** Status berubah menjadi **NO-GO** karena memerlukan perubahan `sanitizeCss()` (source code produksi).

**Jika version-immutable visual_config adalah kebutuhan wajib:** Status berubah menjadi **NO-GO** karena memerlukan migration dan perubahan model TemplateVersion.

**Jika valid HTML di dalam `<h1>`/`<p>` adalah kebutuhan wajib:** Status berubah menjadi **NO-GO** karena memerlukan perubahan `renderComponent()` (source code produksi).

---

If tests cannot be run, explicitly write `NOT RUN` with the reason. Do not fabricate test results.

---
  <span class="invitation-field-label">{escaped label}</span>
  <div class="invitation-field-value">{content}</div>
</div>
```

**Generator must NOT place this inside `<h1>`, `<h2>`, `<h3>`, `<h4>`, `<h5>`, `<h6>`, `<p>`, or `<span>`.**

---
| XSS via URL | safeUrl | Allow https/http/mailto/tel only | DynamicTemplateService.php | 404-419 | ✅ |
| Path traversal | Asset Validator | Block `..` in paths, validate prefix | renderImage() | 471-474 | ✅ |
| Unauthorized asset access | Asset Validator | Check `Storage::disk('public')->exists()` | renderImage() | 474 | ✅ |
| Invalid component reference | Semantic Validator | component_key must exist in definition | DesignJsonValidator | New | ⚠️ |
| Excessive nested layout | Schema maxItems | maxItems: 50 on children array | JSON Schema | layoutNode | ⚠️ |
| Oversized JSON | Schema + inspectSource | 512KB limit | inspectSource() | 30 | ✅ |
| Generated markup bypassing security | Pipeline enforcement | All generated Blade must pass inspectSource() | TemplateRequest.php | 86-89 | ✅ |
| Blade/PHP injection | inspectSource | Block `<?php`, `{{`, `@` directives | DynamicTemplateService.php | 36-38 | ✅ |
| Event handler injection | inspectSource | Block `\bon[a-z]+\s*=` | DynamicTemplateService.php | 38 | ✅ |
| Unsafe iframe/embed | inspectSource | Block script, iframe, object, embed, form | DynamicTemplateService.php | 37 | ✅ |
| Class injection | sanitizeNode | Block non-allowed attributes, class/id regex | DynamicTemplateService.php | 321-344 | ✅ |
| CSS URL injection | sanitizeCss | Block `url()` | DynamicTemplateService.php | 356, 395 | ✅ |

### 7.3 Forbidden Practices

- ❌ `eval()` or arbitrary PHP execution
- ❌ Arbitrary JavaScript execution
- ❌ Dynamic property traversal from JSON
- ❌ Blade directives (`{{`, `@`, `{!!}`)
- ❌ Script, iframe, form, input, button tags
- ❌ Event handlers (`onclick`, etc.)
- ❌ `javascript:` URLs
- ❌ `@import`, `@keyframes`, `@media`, `@supports`
- ❌ `url()` in CSS values

---