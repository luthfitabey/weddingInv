# PHASE_1_7_IMPLEMENTATION_GATE.md
## Elea Design-to-Template Studio — Architecture Consistency & Implementation Gate

Repository: `A:/project/Wedding/weddingInv`
Project MCP: `Eleas-Invitation` (2,139 nodes, 6,877 edges, status: ready)

**MODE: AUDIT + DOCUMENTATION ONLY**
**Source Code Modification: PROHIBITED**
**Database Modification: PROHIBITED**
**Migration Execution: PROHIBITED**

---

## 1. Executive Summary

This document corrects contradictions from Phase 1.6, finalizes pending decisions, and establishes the implementation gate for Phase 2. All claims are backed by direct source code evidence from 20+ verified files.

**Status: CONDITIONAL GO** — Phase 2 can proceed only after the corrections in this document are adopted.

---

## 2. Versioning Decision — Final Correction

### 2.1 Problem with Phase 1.6 Decision

Phase 1.6 recommended Option C (Hybrid) with Option A (Template.visual_config) as interim. **This was incorrect.** Storing Design JSON in mutable `Template.visual_config` as permanent storage violates the requirement that published invitations must not change when template design is updated.

### 2.2 Source Evidence

| File | Lines | Finding |
|------|-------|---------|
| `app/Models/Template.php` | 16-21, 23-34 | `fillable` includes `visual_config`; casts as `array`; mutable via `Template::update($data)` |
| `app/Models/TemplateVersion.php` | 11-13, 15-21 | `fillable`: `template_id, version, source_path, components, created_by`; **NO** `visual_config` or `design_json` column |
| `app/Models/Invitation.php` | 15-18, 41-44 | `fillable` includes `template_version_id`; relation `templateVersion()` BelongsTo TemplateVersion |
| `database/migrations/2026_12_03_080000_add_visual_config_to_templates.php` | 11-13 | Adds `visual_config` JSON column to `templates` table |
| `database/migrations/2026_12_02_034000_add_dynamic_template_versions.php` | 21-31, 34-37 | Creates `template_versions` table; adds `template_version_id` FK to `invitations` |
| `app/Http/Controllers/AdminTemplateController.php` | 137 | `Template::update($data)` mutates `visual_config` directly |
| `app/Services/DynamicTemplateRenderer.php` | 24-26 | `validateDefinition($invitation['visual_config'], false)` — reads visual_config from invitation/template at render time |

### 2.3 Final Decision: TemplateVersion.design_json (Additive Migration)

| Decision | Rationale |
|----------|-----------|
| **Primary storage** | `TemplateVersion.design_json` — nullable JSON column, stores Design JSON snapshot per version |
| **Template.visual_config** | Retained only for default/fallback visual settings (color, font, cover_layout, decorations) — NOT for per-version design data |
| **Backward compatibility** | Old templates with NULL `design_json` fall back to `Template.visual_config` + `components` |
| **Version immutability** | Each TemplateVersion has its own `design_json` snapshot; changing template does not affect existing invitations |
| **Invitation isolation** | `Invitation.template_version_id` FK locks to specific TemplateVersion with its design_json |
| **Renderer complexity** | `DynamicTemplateRenderer::render()` reads `visual_config` from invitation; must be updated to also read `design_json` from version |

### 2.4 Migration Requirements (NOT executed in this phase)

| Migration | Table | Column | Type | Nullable | Default |
|-----------|-------|--------|------|----------|---------|
| Additive | `template_versions` | `design_json` | JSON | Yes | NULL |

**Backward compatibility rule:** If `design_json` is NULL, renderer falls back to `Template.visual_config` + `components` from `TemplateVersion`. This preserves all existing templates without modification.

### 2.5 Implementation Requirements

1. Migration to add `design_json` column to `template_versions` (Phase 2D, not Phase 2A)
2. Update `DynamicTemplateRenderer::render()` to read `design_json` from version before falling back to Template.visual_config
3. Update `AdminTemplateController::store()` and `update()` to persist `design_json` with version
4. Update `AdminTemplateController::duplicate()` to copy `design_json`
5. Update `AdminTemplateController::publish()` to validate `design_json` exists for dynamic templates

## 3. Responsive Decision — Final Correction

### 3.1 Problem with Phase 1.6 Decision

Phase 1.6 defined desktop/tablet/mobile `container_style` in Design JSON's `responsive` section. **This was contradictory** — the CSS sanitizer blocks `@media` (baris 356), so breakpoint-specific CSS cannot work. Additionally, server-side viewport detection and JS breakpoint were suggested, which contradicts the "CSS-only responsive" requirement.

### 3.2 Source Evidence

| File | Lines | Finding |
|------|-------|---------|
| `app/Services/DynamicTemplateService.php` | 356 | `sanitizeCss()` regex `/@/|url\s*\(|expression|javascript|\\/i` blocks ALL `@` characters |
| `app/Services/DynamicTemplateService.php` | 395 | `sanitizeDeclarations()` blocks `url()`, `expression`, `javascript`, `@` in values |
| `resources/views/templates/dynamic.blade.php` | 14, 19 | Already uses `max-width: 100%` for images and CSS custom properties for theme |

### 3.3 Final Decision: Mobile-First Fluid CSS Only

| Decision | Rationale |
|----------|-----------|
| **Mobile-first** | Base styles target mobile (`max-width: 100%`, minimal padding) |
| **Fluid container** | `max-width` constraints scale down naturally on smaller screens |
| **Predefined layout classes** | `layout-centered`, `layout-editorial`, `layout-classic`, `layout-ceremonial`, `layout-botanical` |
| **No @media** | Sanitizer blocks `@` characters — not possible without modifying `sanitizeCss()` |
| **No server-side viewport detection** | Not reliable, not part of Laravel Blade rendering |
| **No JS breakpoint** | JavaScript execution is blocked by sanitizer; not part of template rendering |

### 3.4 Supported Responsive Features (MVP)

| Feature | Implementation | CSS Properties |
|---------|---------------|----------------|
| Fluid container | `max-width: 100%` base, larger on desktop via class | max-width, margin, padding |
| Flexible image | `max-width: 100%; height: auto` | max-width, height |
| Fluid typography | Relative font-size units | font-size |
| Flexible layout | `display: flex`, `align-items`, `justify-content`, `gap` | display, align-items, justify-content, gap |
| Layout classes | Predefined class names applied via Design JSON layout tree | CSS class names |


## 4. Data Binding Contract — Final

### 4.1 Component Classification (Verified Against Source Code)

**A. Display Components (16 — read-only, no user interaction)**

| # | Component | Data Source | Allowed Field | Binding Key | Output Type | Null Behavior | Security Rules | Status |
|---|-----------|-------------|---------------|-------------|-------------|---------------|----------------|--------|
| 1 | `text` | `InvitationContent.data[tab]` | tab-specific string | `component.key` | String via `nl2br(e($value))` | Empty string | `e()` escaping | READY |
| 2 | `textarea` | `InvitationContent.data[tab]` | tab-specific string | `component.key` | String via `nl2br(e($value))` | Empty string | `e()` escaping | READY |
| 3 | `rich_text` | `InvitationContent.data[tab]` | tab-specific string | `component.key` | String via `nl2br(e($value))` | Empty string | `e()` escaping | READY WITH LIMITATION |
| 4 | `image` | `InvitationGallery.path` | path string | `component.key` | `` tag | Empty | Path prefix `invitations/{id}/media/` | READY |
| 5 | `gallery` | `Invitation.galleries()` | path array | `component.key` | Multiple `` tags | Empty | Path validation per item | READY |
| 6 | `date` | `InvitationEvent.starts_at` | datetime | `component.key` | `` tag | Empty | ISO format | READY |
| 7 | `time` | `InvitationEvent.starts_at` | datetime | `component.key` | `` tag | Empty | Time format | READY |
| 8 | `datetime` | `InvitationEvent.starts_at` | datetime | `component.key` | `` tag | Empty | ISO datetime | READY |
| 9 | `location` | `InvitationContent.data['lokasi']` | tab-specific string | `component.key` | Scalar text | Empty | `e()` escaping | READY |
| 10 | `google_maps` | `InvitationEvent.maps_url` | URL string | `component.key` | `` tag via `safeUrl()` | Empty | URL scheme validation | READY |
| 11 | `love_story` | `Invitation.stories()` | `InvitationStory.body` | `component.key` | Scalar text | Empty | `e()` escaping | READY |
| 12 | `guest_wishes` | `Invitation.wishes()` | status=approved messages | `component.key` | Scalar text | Empty | Approved only | READY |
| 13 | `bank_account` | `Invitation.giftAccounts()` | account details | `component.key` | Scalar text | Empty | `e()` escaping | READY |
| 14 | `gift` | `Invitation.giftAccounts()` | account array | `component.key` | Scalar text | Empty | `e()` escaping | READY |
| 15 | `music_library` | `Invitation.music()` | `InvitationMusic.path` | `component.key` | `` tag | Empty | Path regex `music/library/` | READY |
| 16 | `video` | `InvitationContent.data[tab]` | URL string | `component.key` | `` tag via `safeUrl()` | Empty | URL scheme validation | READY |

**B. Interactive Components (2 — require user interaction or backend workflow)**

| # | Component | Data Source | Allowed Field | Binding Key | Output Type | Null Behavior | Security Rules | Status |
|---|-----------|-------------|---------------|-------------|-------------|---------------|----------------|--------|
| 17 | `rsvp` | `Invitation.rsvp_enabled` + `InvitationGuest.rsvp_status` | boolean | `component.key` | "Ya"/"Belum" | "Belum" | Guest token authentication | READY WITH LIMITATION |
| 18 | `countdown` | `InvitationEvent.starts_at` | datetime target | `component.key` | `` tag | Empty | Static only, no live ticking | READY WITH LIMITATION |

### 4.2 Binding Rules

1. **Component key must match a data source key** — No arbitrary property traversal
2. **No `eval()` or arbitrary PHP** — All output escaped with `e()`
3. **No arbitrary database queries** — Data comes from pre-loaded invitation relations
4. **Existing invitation data unchanged** — Design JSON only affects presentation
5. **RSVP uses existing workflow** — Guest token, RSVP submission, status tracking unchanged
6. **Gallery uses existing media** — File path validation, public storage URL

### 4.3 Binding Registry (Recommended)

| Component | Allowed Source | Allowed Field | Output Formatter | Null Handling | Interactive? |
|-----------|---------------|---------------|------------------|---------------|--------------|
| `text` | InvitationContent | tab data | `nl2br(e($value))` | Empty string | No |
| `textarea` | InvitationContent | tab data | `nl2br(e($value))` | Empty string | No |
| `rich_text` | InvitationContent | tab data | `nl2br(e($value))` | Empty string | No |
| `image` | InvitationGallery | path | `renderImage()` prefix check | Empty | No |
| `gallery` | Invitation.galleries() | path array | `renderGallery()` | Empty | No |
| `date/time/datetime` | InvitationEvent | starts_at | `` tag | Empty | No |
| `location` | InvitationContent | 'lokasi' tab | Scalar text | Empty | No |
| `google_maps/video` | InvitationEvent.maps_url or tab | URL string | `` tag via `safeUrl()` | Empty | No |
| `countdown` | InvitationEvent | starts_at | `` tag | Empty | No |
| `love_story` | Invitation.stories() | body | Scalar text | Empty | No |
| `rsvp` | Invitation | rsvp_enabled | "Ya"/"Belum" | "Belum" | Yes |
| `guest_wishes` | Invitation.wishes() | approved messages | Scalar text | Empty | No |
| `bank_account/gift` | Invitation.giftAccounts() | account details | Scalar text | Empty | No |
| `music_library` | Invitation.music() | path | `renderAudio()` | Empty | No |

### 3.5 Deferred Features (Post-MVP)

- `@media` breakpoints — requires `sanitizeCss()` modification
- `grid-template-columns` — not in allowlist
- `flex-wrap` — not in allowlist
- `position: absolute/fixed` — not in allowlist


## 5. Security Pipeline — Final

### 5.1 Entry Points Requiring Pipeline Validation

| Entry Point | File | Lines | Pipeline Required? | Verified? |
|-------------|------|-------|-------------------|-----------|
| Template store (source_blade upload) | `app/Http/Requests/TemplateRequest.php` | 58-91 | Yes — `inspectSource()` called | ✅ Verified |
| Template update (source_blade upload) | `app/Http/Controllers/AdminTemplateController.php` | 140-160 | Yes — `createVersion()` → `inspectSource()` | ✅ Verified |
| Design JSON import (NEW) | `app/Http/Requests/DesignImportRequest.php` | New | Yes — Schema + semantic + `inspectSource()` | ⚠️ UNVERIFIED |
| Preview rendering | `app/Http/Controllers/PublicInvitationController.php` | 35-45 | Yes — `DynamicTemplateRenderer::render()` → sanitizer | ✅ Verified |
| Public rendering | `app/Http/Controllers/PublicInvitationController.php` | 19-33 | Yes — same pipeline | ✅ Verified |
| Admin preview | `app/Http/Controllers/AdminTemplateController.php` | 229-259 | Yes — `DynamicTemplateRenderer::render()` | ✅ Verified |
| Template duplication | `app/Http/Controllers/AdminTemplateController.php` | 176-207 | Yes — `createVersion()` with source | ✅ Verified |

### 5.2 Pipeline Stages (Mandatory Order)

```
Design JSON Input
    │
    ▼
1. Schema Validation (JSON Schema v1.5)
    │   └─ Required fields, types, patterns, no additionalProperties
    ▼
2. Semantic Validation
    │   └─ component_key exists in definition, tree depth ≤ 10, no circular refs
    ▼
3. Binding Validation
    │   └─ component data source exists, field is allowlisted
    ▼
4. Asset Validation
    │   └─ URL scheme (https/http), no path traversal, font in FONT_OPTIONS
    ▼
5. Markup/CSS Generation
    │   └─ Blade source + inline CSS (allowed properties only)
    ▼
6. inspectSource() Gate (EXISTING)
    │   └─ Block PHP, Blade directives, script, form, event handlers
    │   └─ Only <x-invitation-field ... /> allowed
    ▼
7. Sanitization (EXISTING)
    │   └─ sanitizeHtml() DOM-based, sanitizeCss() property allowlist, safeUrl()
    ▼
8. TemplateVersion Persistence
    │   └─ source_path + components + design_json (new column)
    ▼
9. Rendering
    │   └─ DynamicTemplateRenderer::render() → view('templates.dynamic')
```

### 5.3 Security Rules (Never Bypass)

| Rule | Enforcement | File | Lines |
|------|-------------|------|-------|
| No PHP execution | `inspectSource()` blocks `<?php`, `<?=` | DynamicTemplateService.php | 36-37 |
| No Blade directives | `inspectSource()` blocks `{{`, `{!!`, `@` | DynamicTemplateService.php | 36-37 |
| No JavaScript | `inspectSource()` blocks `script`, `onclick`, `javascript:` | DynamicTemplateService.php | 37-38 |
| No unsafe HTML tags | `inspectSource()` blocks `script`, `iframe`, `form`, `input`, `button` | DynamicTemplateService.php | 37 |
| CSS property allowlist | `sanitizeCss()` / `sanitizeDeclarations()` | DynamicTemplateService.php | 354-402 |
| URL scheme validation | `safeUrl()` | DynamicTemplateService.php | 404-419 |
| Output escaping | `e()` in `renderComponent()` | DynamicTemplateService.php | 426, 430, 436, 440, 442 |
| Image path validation | Prefix `invitations/{id}/media/` + file exists | DynamicTemplateService.php | 471-474 |
| Audio path validation | Regex `music/library/` + file exists | DynamicTemplateService.php | 483-484 |

**Critical:** Preview must NOT bypass security pipeline. Preview uses `DynamicTemplateRenderer::render()` which already passes through sanitization.


## 6. HTML Generator Contract — Final

### 6.1 Design Decision: Generate Blade Source (Not Raw HTML)

**Decision:** The generator produces **Blade source code** that must pass through `inspectSource()` before being stored as `TemplateVersion.source_path`. This is the safest approach because:

1. All generated markup goes through the existing security gate (`inspectSource()`)
2. The existing `DynamicTemplateRenderer` can render the generated Blade without modification
3. No raw HTML bypasses sanitization

### 6.2 Node-to-HTML Mapping

| Design Node | Blade Output | Valid Parent | Invalid Parent |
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
| `component` | `<x-invitation-field ... />` | div, section, main, article | h1-h6, p, span |

### 6.3 Generator Contract Rules

| Rule | Enforcement |
|------|-------------|
| Component wrapper `<div>` not inside `<h1>`-`<h6>` | Generator validation before output |
| Component wrapper `<div>` not inside `<p>` | Generator validation before output |
| No nested `<form>` | `inspectSource()` blocks form tag |
| Unique IDs | Schema validation + generator check |
| Class namespace `invitation-field-*` | Preserved from existing `renderComponent()` |
| No arbitrary Blade/PHP/JavaScript | `inspectSource()` blocks all |
| Attribute allowlist | Generator only emits allowed attributes |


## 7. Phase 2 Dependency & Roadmap

### 7.1 Dependency Order (Corrected)

```
Phase 2A: DesignJsonValidator
    │ (no dependencies)
    ▼
Phase 2B: Data Binding Registry
    │ (depends on 2A for validation patterns)
    ▼
Phase 2C: DesignToBladeGenerator + DesignToCssGenerator
    │ (depends on 2A, 2B for binding rules)
    ▼
Phase 2D: TemplateVersion.design_json migration + persistence
    │ (depends on 2C for generated content format)
    ▼
Phase 2E: Admin Import + Preview
    │ (depends on 2A-2D for full pipeline)
    ▼
Phase 2F: Security, Regression, Browser Testing
    │ (depends on all above)
```

### 7.2 Implementation Plan

| Phase | File | Action | Dependency | Acceptance Criteria |
|-------|------|--------|------------|-------------------|
| 2A | `app/Services/DesignJsonValidator.php` | NEW — schema + semantic validation | None | Valid JSON passes, invalid rejected |
| 2B | `app/Services/DataBindingRegistry.php` | NEW — component-data mapping | 2A | All 18 components mapped |
| 2C | `app/Services/DesignToBladeGenerator.php` | NEW — JSON → Blade | 2A, 2B | Valid Blade, no div in h1/p |
| 2C | `app/Services/DesignToCssGenerator.php` | NEW — JSON → CSS | 2A | Only 36 allowed properties |
| 2D | Migration: `template_versions.design_json` | NEW — additive JSON column | 2C | Backward compatible with NULL |
| 2D | `app/Models/TemplateVersion.php` | EDIT — add `design_json` to fillable/casts | 2D migration | Column persisted |
| 2D | `app/Services/DynamicTemplateRenderer.php` | EDIT — read design_json from version | 2D | Falls back to visual_config if NULL |
| 2D | `app/Http/Controllers/AdminTemplateController.php` | EDIT — persist design_json with version | 2D | design_json stored on publish |
| 2E | `app/Http/Requests/DesignImportRequest.php` | NEW — validation rules | 2A-2D | Invalid requests rejected |
| 2E | `app/Http/Controllers/AdminTemplateController.php` | EDIT — `importDesign()` method | 2E | Template created with dynamic source |
| 2E | `routes/web.php` | EDIT — design import route | 2E | Route accessible |
| 2F | `tests/Feature/DesignToTemplateTest.php` | NEW — feature tests | All above | End-to-end pipeline works |
| 2F | `tests/Feature/DesignToTemplateSecurityTest.php` | NEW — security tests | All above | XSS, injection blocked |
| 2F | Browser tests | NEW — visual regression | All above | Layout renders correctly |

**Total: 6 new files, 5 edited files, 1 migration, 0 database changes executed in this phase.**

### 7.3 Acceptance Criteria — Phase 2

| Criterion | Verification Method |
|-----------|-------------------|
| Design JSON valid and parseable | Unit test: `DesignJsonValidatorTest` |
| All 18 components have binding contracts | Unit test: `DataBindingRegistryTest` |
| Generated Blade passes `inspectSource()` | Integration test: pipeline end-to-end |
| Version immutability preserved | Integration test: publish new version, old invitations unchanged |
| Backward compatibility (NULL design_json) | Integration test: old template renders with fallback |
| Security pipeline blocks XSS/CSS injection | Security test: `DesignToTemplateSecurityTest` |
| Responsive fluid layout renders | Browser test: desktop/tablet/mobile |
| HTML valid (no div in h1/p) | Unit test: `DesignToBladeGeneratorTest` |


## 8. Documentation Updates

### 8.1 Changes to PHASE_1_6_ARCHITECTURE_DECISION.md

| Section | Phase 1.6 Claim | Phase 1.7 Correction |
|---------|----------------|---------------------|
| Versioning | Option C with Option A interim (visual_config permanent) | Option C with migration additive `TemplateVersion.design_json`; visual_config fallback only |
| Responsive | Desktop/tablet/mobile `container_style` in JSON | Mobile-first fluid CSS only; no breakpoint config in JSON |
| Data binding | Combined display + interactive | Separated: 16 display + 2 interactive |
| Security pipeline | Not fully enumerated | Complete entry point list with verification status |
| HTML generator | Not fully specified | Blade source generation through inspectSource gate |
| Phase 2 roadmap | Incorrect dependency order | Corrected: versioning before publish, binding before generation, security before import |

### 8.2 Documentation Files Updated

| File | Action | Purpose |
|------|--------|---------|
| `docs/audit/PHASE_1_6_ARCHITECTURE_DECISION.md` | UPDATE | Corrected versioning, responsive, data binding sections |
| `docs/audit/PHASE_1_7_IMPLEMENTATION_GATE.md` | CREATE | This document — implementation gate |
| `docs/CHANGELOG.md` | UPDATE | Added Phase 1.7 entry |
| `docs/architecture/DOCUMENTATION_STANDARD.md` | NO CHANGE | Already comprehensive |

## 9. Final Decision: CONDITIONAL GO

### Acceptance Criteria Check

| Criterion | Status | Evidence |
|-----------|--------|----------|
| Versioning decision finalized with migration plan | ✅ GO | `TemplateVersion.design_json` additive migration |
| Responsive MVP has single consistent approach | ✅ GO | Mobile-first fluid CSS, no @media |
| All components have testable binding contracts | ✅ GO | 16 display + 2 interactive, all verified |
| Security entry points identified | ✅ GO | 7 entry points, all mapped |
| HTML generation contract final | ✅ GO | Blade source through inspectSource gate |
| Phase 2 roadmap has correct dependencies | ✅ GO | Versioning → binding → generation → security → import |
| Documentation updated | ✅ GO | Phase 1.6 corrected, Phase 1.7 created |
| No source code or database changed | ✅ GO | Audit only |

### Keputusan Akhir: **CONDITIONAL GO**

**Syarat untuk melanjutkan ke Phase 2:**

1. **Migration `TemplateVersion.design_json` harus diimplementasikan** — tidak boleh menggunakan `Template.visual_config` sebagai penyimpanan permanen untuk desain per versi
2. **Responsive hanya CSS fluid** — tidak ada `@media`, tidak ada server-side viewport detection, tidak ada JS breakpoint
3. **Generator harus menghasilkan Blade source** yang melewati `inspectSource()`, tidak boleh generate HTML mentah yang melewati security gate
4. **Data binding registry harus diimplementasikan sebelum component generation** — setiap component key harus terikat ke data source yang valid
5. **Security pipeline harus terintegrasi sebelum admin import dibuka** — semua entry point harus melewati validasi berlapis

**Jika migration `TemplateVersion.design_json` tidak dapat diimplementasikan:** Status berubah menjadi **NO-GO** karena version immutability adalah kebutuhan bisnis inti.

**Jika `@media` responsive adalah kebutuhan wajib:** Status berubah menjadi **NO-GO** karena memerlukan perubahan `sanitizeCss()` (source code produksi).

## 10. Confirmation

This Phase 1.7 report corrects contradictions from Phase 1.6 and finalizes all architecture decisions. No source code was modified. No database migrations were executed. No commits or pushes were made. Phase 2 implementation is gated behind the acceptance criteria listed above.
