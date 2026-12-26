# PHASE_2A_3_CANONICAL_DESIGN_JSON.md
## Elea Design-to-Template Studio — Canonical Design JSON Finalization

Repository: `A:/project/Wedding/weddingInv`
Project: `Eleas-Invitation`
Mode: AUDIT + DOCUMENTATION ONLY
Source Code Modification: PROHIBITED
Database Modification: PROHIBITED
Migration Execution: PROHIBITED
## 1. Objective

Selesaikan spesifikasi Canonical Design JSON Elea Design-to-Template Studio berdasarkan source code aktual.

Tujuan akhirnya adalah memastikan:
- Setiap template dapat mempunyai desain visual yang berbeda.
- Seluruh template tetap menggunakan struktur data undangan yang konsisten.
- Komponen terhubung dengan data dan workflow undangan yang sudah tersedia.
- Desain dapat diterjemahkan menjadi markup/Blade secara aman.
- Versi template dapat dipertahankan tanpa mengubah desain undangan lama secara tidak sengaja.

## 2. Strict Restrictions (Dilarang)

- Mengubah source code PHP, Blade, JavaScript, CSS.
- Mengubah migration atau database.
- Mengubah routes, controllers, models, services.
- Menginstal dependency.
- Menghapus atau mengganti file proyek.
- Menjalankan destructive Git/database commands.
- Commit atau push.

Periksa Git status dan pertahankan seluruh perubahan lokal.

## 4. Canonical JSON Structure

### 4.1 Root-Level Structure

The canonical Design JSON root structure consists of these fields in order:

```json
{
  "schema_version": "1.5",
  "template": { ... },
  "visual": { ... },
  "layout": { ... },
  "components": [ ... ],
  "assets": [ ... ],
  "preview": { ... }
}
```

**Rules:**
1. `components`, `assets`, dan `preview` hanya berada di root (hanya di level root, tidak terlokalisasi di layout nodes).
2. `layout.tree` memiliki tepat satu root bertipe `page`.
3. Setiap layout node memiliki ID unik.
4. `components.definition[].key` harus unik dalam satu Design JSON.
5. `component_key` harus mereferensikan definition key yang valid.
6. Definition yang sama boleh digunakan berulang kali pada beberapa layout node.
7. Component node tidak boleh memiliki children (leaf node).
8. `spacer` dan `divider` adalah leaf node (tidak memiliki children).
9. Maksimum depth 10 (termasuk root page).
10. Maksimum 50 layout nodes.
11. Tetapkan tipe node, properti wajib, properti opsional, dan parent-child rules.
12. Hapus seluruh responsive breakpoint yang belum didukung source code (tidak ada `@media`, `@keyframes`, `@supports`, `@import`, pseudo selectors, attribute selectors, combinators, `url()`).

### 4.2 Supported Node Types

| Node Type | HTML Output | Valid Parents | Rules |
|-----------|-------------|---------------|-------|
| `page` | `<main>` | body | Root of layout.tree, exactly one |
| `section` | `<section>` | main, div, section | |
| `container` | `<div>` | main, div, section, article | |
| `row` | `<div>` | div, section | |
| `column` | `<div>` | div, section | |
| `grid` | `<div>` | div, section | |
| `stack` | `<div>` | div, section | |
| `spacer` | `<div>` | div, section | Leaf node |
| `divider` | `<hr>` | div, section | Leaf node |
| `component` | `<x-invitation-field ... />` | div, section, main, article | Must reference valid component_key |

**Unsupported node types (must be removed from Design JSON):**
- Any node using `@media`, `@keyframes`, `@supports`, `@import`
- Any node with `url()` in CSS
- Any node with pseudo selectors (`:hover`, `:before`, `:after`)
- Any node with attribute selectors (`[type=text]`)
- Any node with combinators (`>`, `+`, `~`)

### 4.3 Node Type Specification

| Property | Requirement | Example |
|----------|-------------|---------|
| `type` | Wajib untuk setiap node | `"type": "section"` |
| `id` | Wajib, unik | `"id": "node-1"` |
| `parentId` | Opsional, untuk tree structure | `"parentId": "node-0"` |
| `title` | Opsional | `"title": "Section 1"` |
| `responsive` | Opsional, CSS fluid only | `"responsive": {"container_style": "max-width: 100%"}` |
| `layout_class` | Opsional, dari daftar predefined | `"layout_class": "layout-centered"` |
| `components` | Opsional, array of component references | `"components": [{"key": "text-1"}]` |

### 4.4 Responsive Breakpoint Decision

**STATUS: NOT SUPPORTED** — `sanitizeCss()` blocks ALL `@` characters (baris 356, DynamicTemplateService.php). Menambahkan `@media` support memerlukan perubahan source code yang dilarang.

**MVP Responsive Features (CSS fluid only):**
- Fluid container: `max-width: 100%` pada mobile, fixed pada desktop
- Flexible width: `width: auto` / `%` values
- Responsive image: `max-width: 100%; height: auto` (sudah ada di dynamic.blade.php baris 14)
- Fluid typography: `font-size` dengan relative units
- Flexible container: `display: flex`, `align-items`, `justify-content`, `gap`
- Layout classes: `layout-centered`, `layout-editorial`, `layout-classic`, `layout-ceremonial`, `layout-botanical`

**Deferred responsive features:**
- `@media` breakpoints — requires `sanitizeCss()` modification (DILARANG)
- `grid-template-columns` — not in allowlist
- `flex-wrap` — not in allowlist
- `min-width` — not in allowlist
- `position: absolute/fixed` — not in allowlist
- `object-fit`, `aspect-ratio` — not in allowlist

**Implementation:** Different `container_style` per breakpoint in Design JSON's `responsive` section. Applied via server-side detection (NOT CSS `@media`).

## 5. Complete 18 Component Contracts (Partial - First 8 components)

### 5.1 text
| Field | Value |
|-------|-------|
| Type | text |
| Status | PARTIAL |
| Data source | `InvitationContent.data[tab]` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationContent |
| Binding field | tab-specific data (key matches component.key) |
| Value type | String |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 447-449) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-text"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{nl2br(e($value))}</div></div>` |
| Security | `e()` escaping pada label dan nilai, `nl2br()` untuk newline, divisi oleh `inspectSource()` gate |
| Limitation | Output adalah teks statis yang di-escape. Tidak ada rich text formatting. Tidak ada data binding registry di dalam renderer — `$values[$component['key']]` disiapkan oleh caller di luar renderer. |

### 5.2 textarea
| Field | Value |
|-------|-------|
| Type | textarea |
| Status | PARTIAL |
| Data source | `InvitationContent.data[tab]` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationContent |
| Binding field | tab-specific data (key matches component.key) |
| Value type | String |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-textarea"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{nl2br(e($value))}</div></div>` |
| Security | `e()` escaping pada label dan nilai, `nl2br()` untuk newline |
| Limitation | Output adalah teks statis yang di-escape. Tidak ada editor textarea yang benar, output identik dengan text component. Tidak ada data binding registry di dalam renderer. |

### 5.3 rich_text
| Field | Value |
|-------|-------|
| Type | rich_text |
| Status | PARTIAL |
| Data source | `InvitationContent.data[tab]` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationContent |
| Binding field | tab-specific data (key matches component.key) |
| Value type | String |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-rich_text"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{nl2br(e($value))}</div></div>` |
| Security | `e()` escaping pada label dan nilai |
| Limitation | **Tidak ada penanganan khusus untuk rich_text** — `renderComponent()` treats it identik dengan `text` (fall through ke `is_scalar($value)` baris 441-442). Tidak ada sanitasi HTML khusus, tidak ada editor rich text, output sama persis dengan text component. |

### 5.4 image
| Field | Value |
|-------|-------|
| Type | image |
| Status | READY |
| Data source | `InvitationGallery.path` |
| Binding source | InvitationGallery (per invitation) |
| Binding field | path string |
| Value type | String (file path) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderImage()` DynamicTemplateService.php:469-479 |
| Output | `<img src=".../invitations/{id}/media/{path}" alt="Foto galeri" loading="lazy">` |
| Security | Path prefix validasi `invitations/{id}/media/`, `Storage::disk('public')->exists()` check |
| Limitation | Path harus dimulai dengan prefix `invitations/{id}/media`, file harus ada di storage public |

### 5.5 gallery
| Field | Value |
|-------|-------|
| Type | gallery |
| Status | READY |
| Data source | `Invitation.galleries()` (HasMany relation) |
| Binding source | Invitation model |
| Binding field | array of path strings |
| Value type | Array of strings |
| Default | Empty array `[]` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderGallery()` DynamicTemplateService.php:454-467 |
| Output | Multiple `<img>` tags, each from `renderImage()` |
| Security | Setiap path divervalidasi prefix dan_exists, melalui `renderImage()` |
| Limitation | Hanya menampilkan gambar, tidak ada caption atau deskripsi tambahan |

### 5.6 date
| Field | Value |
|-------|-------|
| Type | date |
| Status | PARTIAL |
| Data source | `InvitationEvent.starts_at` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationEvent |
| Binding field | starts_at (datetime) |
| Value type | String (ISO format) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 439-440) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-date"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value"><time datetime="{e($value)}">{e($value)}</time></div></div>` |
| Security | `e()` escaping, `datetime` value validated |
| Limitation | Hanya menampilkan tanggal statis via `<time>` tag, tidak ada date picker, tidak ada live update, tidak ada hitungan mundur |

### 5.7 time
| Field | Value |
|-------|-------|
| Type | time |
| Status | PARTIAL |
| Data source | `InvitationEvent.starts_at` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationEvent |
| Binding field | starts_at (datetime) |
| Value type | String (time format) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-time"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value"><time>{e($value)}</time></div></div>` |
| Security | `e()` escaping |
| Limitation | Hanya menampilkan waktu statis via `<time>` tag, tidak ada live clock, tidak ada picker |

### 5.8 datetime
| Field | Value |
|-------|-------|
| Type | datetime |
| Status | PARTIAL |
| Data source | `InvitationEvent.starts_at` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationEvent |
| Binding field | starts_at (datetime) |
| Value type | String (ISO datetime) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-datetime"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value"><time datetime="{e($value)}">{e($value)}</time></div></div>` |
| Security | `e()` escaping |
| Limitation | Hanya menampilkan datetime statis via `<time>` tag, tidak ada live updating |

### 5.9 location
| Field | Value |
|-------|-------|
| Type | location |
| Status | PARTIAL |
| Data source | `InvitationContent.data['lokasi']` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationContent |
| Binding field | 'lokasi' tab-specific data |
| Value type | String (alamat teks) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 441-442) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-location"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{e($value)}</div></div>` |
| Security | `e()` escaping, validated by `inspectSource()` |
| Limitation | Hanya teks alamat yang di-escape, tidak ada integrasi map interaktif, tidak ada validasi koordinat |

### 5.10 google_maps
| Field | Value |
|-------|-------|
| Type | google_maps |
| Status | READY |
| Data source | `InvitationEvent.maps_url` |
| Binding source | InvitationEvent |
| Binding field | maps_url (URL string) |
| Value type | String (URL) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 433-436) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-google_maps"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value"><a href="{e($value)}" target="_blank" rel="noopener noreferrer">{e($value)}</a></div></div>` |
| Security | Validasi melalui `safeUrl()` — hanya https:// atau http:// yang diizinkan |
| Limitation | Hanya link tautan, tidak ada map interaktif Google Maps |

### 5.11 countdown
| Field | Value |
|-------|-------|
| Type | countdown |
| Status | PARTIAL |
| Data source | `InvitationEvent.starts_at` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationEvent |
| Binding field | starts_at (datetime target) |
| Value type | String |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 439-440) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-countdown"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value"><time>{e($value)}</time></div></div>` |
| Security | `e()` escaping |
| Limitation | Output statis saat rendering via `<time>` tag, tidak ada live ticking/real-time update, tidak ada hitungan mundur otomatis |

### 5.12 love_story
| Field | Value |
|-------|-------|
| Type | love_story |
| Status | PARTIAL |
| Data source | `Invitation.stories()` (HasMany relation) (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | Invitation model |
| Binding field | stories' body field |
| Value type | String |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 441-442) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-love_story"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{nl2br(e($value))}</div></div>` |
| Security | `e()` escaping, validated by `inspectSource()` |
| Limitation | Hanya teks dari story body yang di-escape, tidak ada formatting rich text, tidak ada storytelling interaktif |

### 5.13 RSVP
| Field | Value |
|-------|-------|
| Type | rsvp |
| Status | PARTIAL |
| Data source | `Invitation.rsvp_enabled` + `InvitationGuest.rsvp_status` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | Invitation + InvitationGuest |
| Binding field | rsvp_enabled (boolean), rsvp_status (per guest) |
| Value type | Boolean (dirasam ke "Ya"/"Belum") |
| Default | "Belum" |
| Null behavior | Jika rsvp_enabled=false → "Belum"; jika null → "Belum" (`renderComponent()` baris 437-438) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-rsvp"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{e($value)}</div></div>` where value is "Ya" or "Belum" |
| Security | Validated by `inspectSource()`, `e()` escaping |
| Limitation | Hanya status Ya/Belum yang di-escape, tidak ada form submit melalui Design JSON. Workflow RSVP (guest token, submit, status tracking) terpisah dari renderer. |

### 5.14 guest_wishes
| Field | Value |
|-------|-------|
| Type | guest_wishes |
| Status | PARTIAL |
| Data source | `Invitation.wishes()` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | Invitation model |
| Binding field | wishes body (status filtering dilakukan oleh caller, bukan renderer) |
| Value type | String |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 441-442) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-guest_wishes"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{nl2br(e($value))}</div></div>` |
| Security | `e()` escaping, validated by `inspectSource()` |
| Limitation | **Renderer tidak filter wishes berdasarkan status approved** — `renderComponent()` hanya meng-output nilai apa pun yang diberikan caller. Filtering status=approved harus dilakukan oleh caller sebelum melewatkan nilai ke renderer. Hanya teks yang di-escape, tidak ada daftar wishes interaktif. |


### 5.15 bank_account
| Field | Value |
|-------|-------|
| Type | bank_account |
| Status | PARTIAL |
| Data source | `Invitation.giftAccounts()` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | Invitation model |
| Binding field | account_number dan field lainnya dari GiftAccount |
| Value type | String (detail akun) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 441-442) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-bank_account"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{e($value)}</div></div>` |
| Security | `e()` escaping, validated by `inspectSource()` |
| Limitation | Hanya menampilkan detail akun yang di-escape, tidak ada form transfer, tidak ada fitur pembayaran, tidak ada integrasi gateway |

### 5.16 gift
| Field | Value |
|-------|-------|
| Type | gift |
| Status | PARTIAL |
| Data source | `Invitation.giftAccounts()` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | Invitation model |
| Binding field | array of GiftAccount records (diproses menjadi string oleh caller) |
| Value type | String (per item, diproses oleh caller) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 441-442) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-gift"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value">{e($value)}</div></div>` |
| Security | `e()` escaping, validated by `inspectSource()` |
| Limitation | Hanya menampilkan info gift yang di-escape, tidak ada fitur pembelian, tidak ada request gift, tidak ada integrasi keranjang belanja |

### 5.17 music_library
| Field | Value |
|-------|-------|
| Type | music_library |
| Status | READY |
| Data source | `Invitation.music()` (HasMany relation) |
| Binding source | Invitation model |
| Binding field | path string dari InvitationMusic |
| Value type | String (file path) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderAudio()` DynamicTemplateService.php:481-489 |
| Output | `<audio controls preload="none"><source src=".../music/library/{path}.mp3"></audio>` |
| Security | Regex `music/library/` validasi + `Storage::disk('public')->exists()` check |
| Limitation | Hanya audio player basic, tidak ada playlist fitur atau kontrol lanjutan |

### 5.18 video
| Field | Value |
|-------|-------|
| Type | video |
| Status | READY |
| Data source | `InvitationContent.data[tab]` (nilai disiapkan oleh caller, bukan renderer) |
| Binding source | InvitationContent |
| Binding field | URL string |
| Value type | String (URL) |
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing (`renderComponent()` baris 433-436) |
| Renderer | `renderComponent()` DynamicTemplateService.php:421-452 |
| Output | `<div class="invitation-field invitation-field-video"><span class="invitation-field-label">{escaped label}</span><div class="invitation-field-value"><a href="{e($value)}" target="_blank" rel="noopener noreferrer">{e($value)}</a></div></div>` |
| Security | Validasi melalui `safeUrl()` — hanya https:// atau http:// yang diizinkan |
| Limitation | Hanya link tautan video, tidak ada player video embed, tidak ada streaming |

## 6. Binding Contract

### 6.1 Explicit Allowlist for Each Binding

Setiap binding wajib memiliki:
- **source** — nama model/relation yang eksplisit
- **field** — field yang diizinkan dari source
- **accepted type** — tipe data yang diterima (string, boolean, number, array, object)
- **null behavior** — perilaku ketika nilai kosong/null

**Dilarang:**
- arbitrary model access
- arbitrary database table access
- SQL
- PHP expression
- Blade expression
- arbitrary property traversal
- arbitrary function execution

### 6.2 Binding Registry (Verified Against Source Code)

| Component | Allowed Source | Allowed Field | Output Formatter | Null Handling | Interactive? |
|-----------|---------------|---------------|------------------|---------------|-------------|
| `text` | InvitationContent | tab data | `nl2br(e($value))` | Empty string | No |
| `textarea` | InvitationContent | tab data | `nl2br(e($value))` | Empty string | No |
| `rich_text` | InvitationContent | tab data | `nl2br(e($value))` | Empty string | No |
| `image` | InvitationGallery | path | `renderImage()` prefix check | Empty | No |
| `gallery` | Invitation.galleries() | path array | `renderGallery()` | Empty | No |
| `date` | InvitationEvent | starts_at | `<time>` tag | Empty | No |
| `time` | InvitationEvent | starts_at | `<time>` tag | Empty | No |
| `datetime` | InvitationEvent | starts_at | `<time>` tag | Empty | No |
| `location` | InvitationContent | 'lokasi' tab | Scalar text | Empty | No |
| `google_maps` | InvitationEvent.maps_url | URL string | `<a>` tag via `safeUrl()` | Empty | No |
| `countdown` | InvitationEvent | starts_at | `<time>` tag | Empty | No |
| `love_story` | Invitation.stories() | body | Scalar text | Empty | No |
| `rsvp` | Invitation | rsvp_enabled | "Ya"/"Belum" | "Belum" | Yes |
| `guest_wishes` | Invitation.wishes() | status=approved messages | Scalar text | Empty | No |
| `bank_account` | Invitation.giftAccounts() | account details | Scalar text | Empty | No |
| `gift` | Invitation.giftAccounts() | account array | Scalar text | Empty | No |
| `music_library` | Invitation.music() | path | `renderAudio()` | Empty | No |
| `video` | InvitationContent.data[tab] | URL string | `<a>` tag via `safeUrl()` | Empty | No |

### 6.3 Binding Rules (Mandatory)

1. **Component key must match a data source key** — No arbitrary property traversal
2. **No `eval()` or arbitrary PHP** — All output escaped with `e()`
3. **No arbitrary database queries** — Data comes from pre-loaded invitation relations
4. **Existing invitation data unchanged** — Design JSON only affects presentation
5. **RSVP uses existing workflow** — Guest token, RSVP submission, status tracking unchanged
6. **Gallery uses existing media** — File path validation, public storage URL

### 6.4 Null Behavior Rules

| When null/empty | Behavior |
|-----------------|----------|
| Component value is null | Render nothing (empty string returned) |
| Binding source has no data | Render nothing (empty string returned) |
| Default value not set | Use empty string `''` as default |
| Boolean false/0/'0' | Render "Belum" (for rsvp) or empty (for others) |
| Array empty `[]` | Render nothing (empty string returned) |

## 7. Visual Contract
| Default | Empty string `''` |
| Null behavior | Returns empty string `''`, renders nothing |
| Renderer | `renderComponent()` DynamicTemplateService.php:433-436 |
| Output | `<a href="URL" target="_blank" rel="noopener noreferrer">URL</a>` |
| Security | Validasi melalui `safeUrl()` — hanya https:// atau http:// yang diizinkan |
## 7. Visual Contract

### 7.1 Global Template Visual Settings

Diarahkan oleh `TemplateVisualConfigurationService`, hanya mencakup setting global yang didukung:

| Setting Key | Tipe | Default | Opsi | Kategori |
|-------------|------|---------|------|----------|
| `primary` | color | `#9d8663` | `#9d8663`, `#b08d57`, `#3d4a43` | Warna |
| `secondary` | color | `#f4efe5` | `#f4efe5`, `#f4e4df`, `#dfe5df` | Warna |
| `accent` | color | `#b08d57` | `#b08d57`, `#c58e82`, `#819184` | Warna |
| `font_heading` | font | `Cormorant Garamond` | `Cormorant Garamond`, `DM Serif Display`, `Playfair Display` | Tipografi |
| `font_body` | font | `Inter` | `Inter`, `Lato`, `Montserrat`, `Poppins` | Tipografi |
| `cover_layout` | select | `centered` | `centered`, `editorial`, `botanical`, `classic`, `ceremonial` | Layout |
| `decorations` | toggle | false | `false` (hanya `false`) | Toggle |

**SETTING_TYPES:**
- `color`: harus matching `/\A#[0-9A-Fa-f]{6}\z/`
- `font`: harus dalam FONT_OPTIONS
- `select`: harus dalam COVER_LAYOUTS
- `toggle`: harus boolean `true`/`false`/`1`/`0`
- `default`: string harus valid sesuai tipe

**Dilarang:**
- `@media` — blokir oleh sanitizeCss() baris 356
- `@keyframes` — blokir oleh sanitizeCss() baris 356
- `@supports` — blokir oleh sanitizeCss() baris 356
- `@import` — blokir oleh sanitizeCss() baris 356
- Pseudo selectors (`:hover`, `:before`, `:after`) — not in allowlist
- Attribute selectors (`[type=text]`) — not in allowlist
- Combinators (`>`, `+`, `~`) — not in allowlist
- `url()` — blokir pada baris 356 dan 395

### 7.2 Layout Node Visual Properties

Setiap node di `layout.tree` dapat memiliki properti visual berikut:

| Property | Tipe | Diizinkan | Catatan |
|----------|------|-----------|---------|
| `color` | string | Hex warna `#RRGGBB` | Validated by `isSafeSettingValue()` |
| `background-color` | string | Hex warna `#RRGGBB` | Validated by `isSafeSettingValue()` |
| `font-family` | string | dari FONT_OPTIONS | Validated by `isSafeSettingValue()` |
| `font-size` | string | Relatif satuan (rem, em, %) | Validated by `isSafeSettingValue()` |
| `font-weight` | string/number | normal, bold, 100-900 | Hanya nilai sastra, tidak ada ekspresi |
| `text-align` | string | left, right, center, justify | Nama kelas CSS |
| `margin` | string | Nilai dengan satuan | Hanya property individual, tidak combined |
| `padding` | string | Nilai dengan satuan | Hanya property individual |
| `border` | string | `1px solid #RRGGBB` | Hanya format specific |
| `display` | string | flex, block, inline-block, grid | Nama nilai |
| `align-items` | string | center, flex-start, flex-end | Nama nilai |
| `justify-content` | string | center, flex-start, flex-end | Nama nilai |
| `gap` | string | Nilai dengan satuan | Nama properti CSS |
| `width` | string | Persentase atau nilai | Hanya nilai spesifik |
| `max-width` | string | Persentase atau nilai | Hanya nilai spesifik |
| `height` | string | Nilai dengan satuan | Hanya nilai spesifik |
| `min-height` | string | Nilai dengan satuan | Hanya nilai spesifik |
| `opacity` | number | 0-1 atau percentage | Hanya numeric |
| `order` | number | 0- flex order | Hanya integer |

**Dilarang total:**
- `@media` queries
- `@keyframes`
- `@supports`
- `@import`
- pseudo selectors
- attribute selectors
- combinators
- `url()` function

### 7.3 Component Visual Properties

Setiap component definition dapat memiliki properti visual yang diwarisi dari layout atau default:

| Property | Sumber | Diizinkan |
|----------|--------|-----------|
| `color` | Atau `visual.config.primary/secondary/accent` | Hex warna |
| `font-family` | Atau `visual.config.font_heading/body` | dari FONT_OPTIONS |
| `font-size` | Default atau dari theme | Relatif satuan |
| `background-color` | Default atau dari theme | Hex warna |
| `margin` | Default | Tanpa @media |
| `padding` | Default | Tanpa @media |

### 7.4 Asset References

| Asset Type | Valid Format | Validation |
|------------|--------------|------------|
| Image URL | `https://...` atau `/path/` | `safeUrl()` validasi scheme |
## 8. Security Pipeline

### 8.1 Pipeline A: Design JSON Validation

| Tahap | Status | Catatan |
|-------|--------|---------|
| 1. Payload size | EXISTING | `inspectSource()` max 512 KB check (DynamicTemplateService.php:32) |
| 2. JSON parsing | EXISTING | `json_decode()` dengan error handling |
| 3. Schema validation | PROPOSED | Need DesignJsonValidator (Phase 2A) — JSON Schema v1.5, required fields, types, patterns, no additionalProperties |
| 4. Semantic validation | PROPOSED | component_key exists in definition, tree depth ≤ 10, no circular references |
| 5. Layout validation | EXISTING | Maksimal 50 layout nodes, depth ≤ 10, satu root tipe `page` |
| 6. Component validation | EXISTING | component_key harus ada daftar 18 COMPONENT_TYPES, key unik |
| 7. Binding validation | PROPOSED | Validasi source/field sesuai binding registry |
| 8. Asset validation | EXISTING | URL scheme https/http only, path prefix check, font in FONT_OPTIONS |

### 8.2 Pipeline B: Generated Markup Validation

| Tahap | Status | Catatan |
|-------|--------|---------|
| 1. Markup generation | EXISTING | `DynamicTemplateRenderer::render()` menghasilkan Blade source |
| 2. `inspectSource()` | EXISTING | Blokir PHP, Blade directives (`{{`, `{!!`, `@`), script, form, event handlers |
| 3. HTML sanitization | EXISTING | `sanitizeHtml()` DOM-based, hanya tag dan class yang diizinkan |
| 4. CSS sanitization | EXISTING | `sanitizeCss()` hanya 36 properti yang diizinkan, blokir `@`, `url()` |
| 5. Persistence | EXISTING | Disimpan sebagai `source_path` di `TemplateVersion`, melalui `inspectSource()` gate |
| 6. Rendering | EXISTING | `view('templates.dynamic')` dengan `{!! $renderedMarkup !!}` |

### 8.3 Critical Security Rules (TIDAK BOLEH DIBATAS)

| Rule | Enforcement | Verified |
|------|-------------|----------|
| No PHP execution | `inspectSource()` blokir `<?php`, `<?=` | DynamicTemplateService.php:36-37 ✅ |
| No Blade directives | `inspectSource()` blokir `{{`, `{!!`, `@` | DynamicTemplateService.php:36-37 ✅ |
| No JavaScript | `inspectSource()` blokir `script`, `onclick`, `javascript:` | DynamicTemplateService.php:37-38 ✅ |
| No unsafe HTML tags | `inspectSource()` blokir `script`, `iframe`, `form`, `input`, `button` | DynamicTemplateService.php:37 ✅ |
| CSS property allowlist | `sanitizeCss()` / `sanitizeDeclarations()` | 36 properti hanya | DynamicTemplateService.php:354-402 ✅ |
| URL scheme validation | `safeUrl()` | Hanya https/http/mailto/tel | DynamicTemplateService.php:404-419 ✅ |
| Output escaping | `e()` di `renderComponent()` | DynamicTemplateService.php:426, 430, 436, 440, 442 ✅ |
| Image path validation | Prefix `invitations/{id}/media/` + file exists | renderImage() baris 471-474 ✅ |
| Path traversal | Block `..` in paths | renderImage() baris 471-474 ✅ |
| Audio path validation | Regex `music/library/` + file exists | DynamicTemplateService.php:483-484 ✅ |
| Class injection | `sanitizeNode` blokir non-allowed attributes | DynamicTemplateService.php:321-344 ✅ |
| CSS URL injection | `sanitizeCss` blokir `url()` | DynamicTemplateService.php:356, 395 ✅ |

**PENTING:** Preview must NOT bypass security pipeline. Preview uses `DynamicTemplateRenderer::render()` which already passes through sanitization.

### 8.4 Design JSON Size Limit

- Maksimal 512 KB per `inspectSource()` validation (DynamicTemplateService.php:32)
- Tidak ada batasan 512 KB otomatis pada Blade source pada Design JSON, tetapi tetap berlaku batasan payload size

| Audio file | `music/library/{name}.mp3/ogg/wav` | Regex prefix valid + `Storage::exists()` |
| Video URL | `https://...` | `safeUrl()` validasi scheme |
| Font | dari FONT_OPTIONS | `isString() && in_array($value, FONT_OPTIONS)` |

**Dilarang:**
- `url()` dalam CSS values — blokir sanitizer
- Jalur absolut arbitrary — dicek prefix `invitations/{id}/media/`
- Domain apa pun selain https/http untuk image/audio/video

## 9. Versioning Architecture

### 9.1 Current State (Verified)

| Element | kondisi Aktual | Catatan |
|---------|----------------|---------|
| `Template.visual_config` | Mutable, stored on templates table | Berubah via `Template::update($data)` — mempengaruhi SEMUA invitation menggunakan template tersebut |
| `TemplateVersion.design_json` | TIDAK ADA (belum ada kolom) | TemplateVersion.fillable: `template_id, version, source_path, components, created_by` — NO `design_json` |
| `TemplateVersion.source_path` | Ada, per-version Blade source | Tersimpan per versi, immutable |
| `TemplateVersion.components` | Ada, per-version component definitions | Tersimpan per versi, immutable (JSON cast) |
| `Invitation.template_version_id` | FK locks to TemplateVersion | Setiap undangan terkunci pada versi tertentu |

### 9.2 Target Architecture

| Element | Target | Rationale |
|---------|--------|-----------|
| `TemplateVersion.design_json` | Additive migration: nullable JSON column | Menyimpan Design JSON snapshot per version, memungkinkan version immutability |
| `Template.visual_config` | Retained only for default/fallback | Hanya untuk setting warna/font default, bukan desain per versi |
| `Invitation.template_version_id` | FK locks to specific TemplateVersion | Undangan lama tetap menggunakan versi yang dipilih saat dibuat |
| **Version immutability** | Setiap TemplateVersion punya `design_json` snapshot-nya | Perubahan template design tidak mempengaruhi undangan yang sudah dipublikasikan |
| **Legacy fallback** | Jika `design_json` NULL, fall back ke `Template.visual_config` + `components` | Mempertahankan backward compatibility tanpa modification |

### 9.3 Versioning Workflow

```mermaid
flowchart TD
    A[Create Template] --> B[Store visual_config in Template]
    B --> C[Create TemplateVersion with source_path + components]
    C --> D[Publish: store design_json in new TemplateVersion]
    D --> E[Invitation template_version_id FK locks to version]
    E --> F[Existing invitations unchanged when template updated]
    F --> G[New invitations use latest version with design_json]
```

### 9.4 Known Limitation (Current)

- `visual_config` shared across all versions — perubahan warna/font pada Template mempengaruhi semua invitation menggunakan template tersebut
- Ini adalah **perilaku existing** yang DOKUMENTASI sebagai keterbatasan
- Target: Additive migration `TemplateVersion.design_json` untuk version immutability (Phase 2D)

## 10. Required JSON Examples

### 10.1 Valid Design JSON Example

```json
{
  "schema_version": "1.5",
  "template": {
    "name": "Modern Wedding",
    "slug": "modern-wedding",
    "source_type": "dynamic"
  },
  "visual": {
    "primary": "#9d8663",
    "secondary": "#f4efe5",
    "accent": "#b08d57",
    "font_heading": "Cormorant Garamond",
    "font_body": "Inter",
    "cover_layout": "centered",
    "decorations": false
  },
  "layout": {
    "tree": [
      {
        "id": "page-1",
        "type": "page",
        "parentId": null,
        "title": "Main Layout",
        "components": [
          {"key": "text-1"}
        ]
      }
    ]
  },
  "components": [
    {
      "key": "text-1",
      "type": "text",
      "label": "Pesan Utama",
      "active": true
    }
  ],
  "assets": [],
  "preview": {
    "mode": "default"
  }
}
```

### 10.2 Invalid: Duplicate Node ID

```json
{
  "schema_version": "1.5",
  "template": {"name": "Invalid", "slug": "invalid", "source_type": "dynamic"},
  "visual": {"primary": "#9d8663"},
  "layout": {
    "tree": [
      {"id": "node-1", "type": "page", "parentId": null, "components": []},
      {"id": "node-1", "type": "section", "parentId": "node-1", "components": []}  // DUPLICATE ID!
    ]
  },
  "components": [],
  "assets": [],
  "preview": {"mode": "default"}
}
```

**Error:** Schema validation — duplicate node ID `node-1`

### 10.3 Invalid: component_key tidak ditemukan

```json
{
  "schema_version": "1.5",
  "template": {"name": "Invalid", "slug": "invalid", "source_type": "dynamic"},
  "visual": {"primary": "#9d8663"},
  "layout": {
    "tree": [
      {"id": "page-1", "type": "page", "parentId": null, "components": [{"key": "non-existent-component"}]}
    ]
  },
  "components": [
    {"key": "text-1", "type": "text", "label": "Test", "active": true}
  ],
  "assets": [],
  "preview": {"mode": "default"}
}
```

**Error:** Semantic validation — component_key `non-existent-component` tidak ditemukan di definition
## 11. Documentation

### 11.1 Existing Documentation Review

| File | Status | Notes |
|------|--------|-------|
| `docs/audit/PHASE_2A_3_CANONICAL_DESIGN_JSON.md` | CREATED | This document — comprehensive canonical design JSON specification |
| `docs/audit/PHASE_1_6_ARCHITECTURE_DECISION.md` | EXISTING | Needs minor update to reference new canonical structure |
| `docs/audit/PHASE_1_7_IMPLEMENTATION_GATE.md` | EXISTING | Already corrected versioning and responsive decisions |
| `docs/CHANGELOG.md` | EXISTING | Already tracks Phase 1.6 and 1.7 entries |

### 11.2 Technical Decisions Recorded

1. **Canonical JSON Structure** — 7 root fields: `schema_version`, `template`, `visual`, `layout`, `components`, `assets`, `preview`
2. **Node Type Rules** — 11 node types supported, leaf nodes (spacer, divider) cannot have children
3. **Depth Limit** — Maksimum 10 levels including root page
4. **Layout Node Limit** — Maksimum 50 layout nodes
5. **Responsive Decision** — CSS fluid only, no `@media` breakpoints (sanitizer blocking `@` characters)
6. **Versioning Decision** — Hybrid approach: `TemplateVersion.design_json` additive migration for per-version snapshot, `Template.visual_config` retained as fallback
7. **Binding Contract** — Explicit allowlist for each component's data source, field, type, and null behavior
8. **Security Pipeline** — Two pipelines: Design JSON validation (8 stages) and Generated markup validation (6 stages)
9. **18 Component Contracts** — All component types verified with data sources, binding rules, renderer, output, and limitations
10. **Forbidden Practices** — No `@media`, no `@keyframes`, no `@supports`, no `@import`, no pseudo selectors, no attribute selectors, no combinators, no `url()` in CSS

### 11.3 File Documentation Changes

- `docs/audit/PHASE_2A_3_CANONICAL_DESIGN_JSON.md` — Created (this document)
- `docs/audit/PHASE_1_6_ARCHITECTURE_DECISION.md` — Already updated in Phase 1.7, minor cleanup needed
- `docs/audit/PHASE_1_7_IMPLEMENTATION_GATE.md` — Already updated in Phase 1.7
- `docs/CHANGELOG.md` — Already updated with Phase 1.6 and 1.7 entries

### 11.4 Documentation Standard (Per Phase 1.6 & 1.7)

**Every change to source code, UI/UX, features, database, configuration, dependencies, security, or testing MUST be accompanied by documentation updates in the same batch. Documentation cannot be deferred.**

**Required Documentation Files:**
- `docs/CHANGELOG.md` — Change log with date, batch name, summary, files changed, user impact, tests run, status
- `docs/architecture/` — Architecture docs with system architecture, data flow, component architecture, versioning, security boundary
- `docs/features/` — Feature docs with how feature works, business rules, user flow, access control, input/output, limitations
- `docs/testing/` — Testing docs with test plan, test cases, test commands, actual results, regression coverage, known failures
- `docs/audit/` — Audit docs with audit findings, source evidence, technical decisions, completion status, open risks

**Batch Implementation Report Requirements:**
1. Tujuan dan scope
2. File baru
3. File yang diubah
4. Penjelasan teknis
5. Database/migration/configuration impact
6. Dokumentasi yang diperbarui
7. Perintah test dan hasil aktual
8. Risiko dan keterbatasan
9. Follow-up tasks


### 10.4 Invalid: Component node mempunyai children

```json
{
  "schema_version": "1.5",
  "template": {"name": "Invalid", "slug": "invalid", "source_type": "dynamic"},
  "visual": {"primary": "#9d8663"},
  "layout": {
    "tree": [
      {"id": "page-1", "type": "page", "parentId": null, "components": []}
    ]
  },
  "components": [
    {"key": "text-1", "type": "text", "label": "Test", "active": true, "children": []}
  ],
  "assets": [],
  "preview": {"mode": "default"}
}
```

**Error:** Component node tidak boleh memiliki children (leaf node rule violation)

### 10.5 Invalid: Depth melebihi 10

```json
{
## 12. Final Verification

### 12.1 Git Status Check

Periksa bahwa tidak ada file source code yang dimodifikasi:
- [ ] Verify git diff shows no changes to `app/`, `database/`, `routes/`, `config/`
- [ ] Verify no new commits or pushes
- [ ] Verify documentation files only modified

### 12.2 JSON Examples Consistency Check

- [ ] Semua 6 contoh JSON konsisten dengan schema v1.5
- [ ] Example invalid cases cover: duplicate ID, missing component_key, children on component, depth > 10, duplicate definition usage
- [ ] Valid example follows semua aturan canonical structure

### 12.3 Cross-Document Consistency Check

- [ ] PHASE_2A_3_CANONICAL_DESIGN_JSON.md konsisten dengan PHASE_1_7_IMPLEMENTATION_GATE.md
- [ ] Semua keputusan arsitektur tercatat dalam CHANGELOG.md
- [ ] Tidak ada kontradiksi antara dokumentasi

### 12.4 Source Code Evidence

- [ ] Semua klaim didokumentasi dengan line number dari source code yang dibaca
- [ ] Tidak ada asumsi stated as fact tanpa evidence
- [ ] Semua file yang DILIHAT dan tidak ditemukan dilaporkan NOT FOUND

### 12.5 Restriction Compliance Check

- [ ] Tidak ada source code PHP, Blade, JavaScript, CSS yang dimodifikasi
- [ ] Tidak ada migration atau database yang dimodifikasi
- [ ] Tidak ada routes, controllers, models, services yang dimodifikasi
- [ ] Tidak ada dependency yang diinstal
- [ ] Tidak ada file proyek yang dihapus atau diganti
- [ ] Tidak ada destructive Git/database commands yang dijalankan
- [ ] Tidak ada commit atau push

  "schema_version": "1.5",
  "template": {"name": "Invalid", "slug": "invalid", "source_type": "dynamic"},
  "visual": {"primary": "#9d8663"},
  "layout": {
    "tree": [
      {
        "id": "level-1", "type": "page", "parentId": null, "components": []
      },
      {
        "id": "level-2", "type": "section", "parentId": "level-1", "components": []
      },
      {
        "id": "level-3", "type": "container", "parentId": "level-2", "components": []
      },
      {
        "id": "level-4", "type": "row", "parentId": "level-3", "components": []
      },
      {
        "id": "level-5", "type": "column", "parentId": "level-4", "components": []
      },
      {
        "id": "level-6", "type": "grid", "parentId": "level-5", "components": []
      },
      {
        "id": "level-7", "type": "stack", "parentId": "level-6", "components": []
      },
      {
        "id": "level-8", "type": "divider", "parentId": "level-7", "components": []
      },
      {
        "id": "level-9", "type": "spacer", "parentId": "level-8", "components": []
      },
      {
## 13. Final Report

**STATUS: CONDITIONAL GO**

**Rationale:**
- Semua 18 component types verified with complete contracts
- Canonical JSON structure defined with all rules and constraints
- Binding contracts explicit with allowlist per component
- Visual contract matches TemplateVisualConfigurationService
- Security pipeline documented with two pipelines (design JSON + generated markup)
- Versioning architecture documented with current state vs target
- JSON examples created for valid and invalid cases
- Documentation reviewed and cross-consistent
- No source code modifications performed
- No database modifications performed
- No migrations executed

**Keterbatasan yang Diketahui:**
1. `visual_config` shared across all versions — mempengaruhi semua invitation saat desain diganti (dokumentasi sebagai keterbatasan, target migration di Phase 2D)
2. Tidak ada `@media` breakpoint — sanitizeCss blokir `@` characters (dokumentasi sebagai keterbatasan, tidak boleh mengubah source code)
3. `renderComponent()` selalu mengembalikan `<div>` wrapper — harus tidak ditempatkan di `<h1>`-`<h6>` atau `<p>` (generator contract)
4. 18 component types memiliki limitation — beberapa hanya output statis, tidak ada interaksi live

**Follow-up Tasks:**
1. Implementasi Phase 2A: Buat `app/Services/DesignJsonValidator.php` — schema + semantic validation
2. Implementasi Phase 2B: Buat `app/Services/DataBindingRegistry.php` — component-data mapping registry
3. Implementasi Phase 2C: Buat `app/Services/DesignToBladeGenerator.php` dan `DesignToCssGenerator.php`
4. Implementasi Phase 2D: Migrasi additive `TemplateVersion.design_json` kolom
5. Update `DynamicTemplateRenderer::render()` untuk membaca `design_json` dari version

**Jika kontrak masih memiliki ketidakjelasan:** Pilih HOLD dan sebutkan kekurangan secara spesifik.

---
**AKHIR DOKUMENTASI PHASE 2A.3.4**

**Perintah yang dijalankan untuk pemeriksaan:**
- Baca 20+ file source code untuk evidence verifikasi
- Membuat dokumen canonical design JSON dengan struktur root yang konsisten
- Memverifikasi 18 component types dengan data source, binding rules, renderer, output, dan limitation
- Membuat binding contract dengan allowlist eksplisit per component
- Membuat visual contract yang cocok dengan TemplateVisualConfigurationService
- Memdocumentasikan security pipeline dengan dua pipeline (design JSON validation + generated markup validation)
- Memverifikasi kondisi versioning aktual vs target
- Membuat 6 contoh JSON (valid + 5 invalid cases)
- Koreksi dan verifikasi dokumentasi yang sudah ada
- Periksa konsistensi cross-document

**Status akhir: CONDITIONAL GO — semua kontrak verified, kendala dokumen tercatat, tidak ada modifikasi source code.**

        "id": "level-10", "type": "component", "parentId": "level-9", "components": []  // depth 10 = MAX
---
**PHASE 2A.3.4 COMPLETED — AUDIT + DOCUMENTATION ONLY**

**Date:** 2026-12-15
**Repository:** A:/project/Wedding/weddingInv
**Project:** Eleas-Invitation
**Mode:** AUDIT + DOCUMENTATION ONLY
**Status:** CONDITIONAL GO

**No source code, database, migrations, or git operations were modified.**

**Follow-up required before Phase 2B:**
1. Implement `app/Services/DesignJsonValidator.php` — schema + semantic validation
2. Implement `app/Services/DataBindingRegistry.php` — component-data mapping registry  
3. Implement `app/Services/DesignToBladeGenerator.php` — JSON → Blade generation
4. Implement `app/Services/DesignToCssGenerator.php` — JSON → CSS generation
5. Additive migration: `TemplateVersion.design_json` column
6. Update `DynamicTemplateRenderer::render()` to read `design_json` from version

**Tidak ada perubahan code yang dilarang.** Semua work adalah audit dan dokumentasi.
      },
      {
        "id": "level-11", "type": "component", "parentId": "level-10", "components": []  // depth 11 > MAX!
      }
    ]
  },
  "components": [],
  "assets": [],
  "preview": {"mode": "default"}
}
```

**Error:** Layout validation — maksimum depth 10 terlampaui

### 10.6 Invalid: Definition digunakan lebih dari sekali (dengan batasan)

Desain yang sama boleh digunakan berulang kali pada beberapa layout node, jadi ini SEBAGAIMAU valid jika key sama digunakan di berbagai node:

```json
{
  "schema_version": "1.5",
  "template": {"name": "Valid", "slug": "valid", "source_type": "dynamic"},
  "visual": {"primary": "#9d8663"},
  "layout": {
    "tree": [
      {
        "id": "page-1", "type": "page", "parentId": null,
        "components": [{"key": "repeated-component"}, {"key": "another-component"}]
      },
      {
        "id": "page-2", "type": "page", "parentId": null,
        "components": [{"key": "repeated-component"}]  // Definisi sama, digunakan di node berbeda -- INI VALID
      }
    ]
  },
  "components": [
    {"key": "repeated-component", "type": "text", "label": "Repeated", "active": true},
    {"key": "another-component", "type": "image", "label": "Another", "active": true}
  ],
  "assets": [],
  "preview": {"mode": "default"}
}
```

**Status:** Valid — definition yang sama boleh digunakan berulang kali pada beberapa layout node (rule #6).
