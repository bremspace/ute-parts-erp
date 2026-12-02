---
name: Bremspace Prism Enterprise
description: High-density operational ERP/POS workstation and crisp touch-first sparepart storefront
colors:
  primary: "#4F46E5"
  primary-hover: "#4338CA"
  primary-fg: "#FFFFFF"
  accent: "#D97706"
  mint: "#10B981"
  amber: "#F59E0B"
  red: "#EF4444"
  bg-dark: "#090D16"
  surface-dark: "#0F172A"
  elevated-dark: "#141E33"
  bg-light: "#F1F5F9"
  surface-light: "#FFFFFF"
  text-dark: "#F8FAFC"
  text-light: "#0F172A"
  text-muted: "#94A3B8"
  border-dark: "#1E293B"
  border-light: "#E2E8F0"
typography:
  display:
    fontFamily: "Plus Jakarta Sans, Instrument Sans, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.25
    letterSpacing: "-0.025em"
  headline:
    fontFamily: "Plus Jakarta Sans, Instrument Sans, sans-serif"
    fontSize: "1.25rem"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "-0.02em"
  body:
    fontFamily: "Instrument Sans, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
    letterSpacing: "0em"
  label:
    fontFamily: "JetBrains Mono, Instrument Sans, monospace"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.3
    letterSpacing: "0.04em"
rounded:
  sm: "0.5rem"
  md: "0.75rem"
  lg: "1rem"
  full: "9999px"
spacing:
  xs: "0.25rem"
  sm: "0.5rem"
  md: "1rem"
  lg: "1.5rem"
  xl: "2rem"
components:
  button-primary:
    backgroundColor: "{colors.primary}"
    textColor: "{colors.primary-fg}"
    rounded: "{rounded.md}"
    padding: "0.5rem 1rem"
    height: "44px"
  button-primary-hover:
    backgroundColor: "{colors.primary-hover}"
  button-secondary:
    backgroundColor: "{colors.surface-light}"
    textColor: "{colors.text-light}"
    rounded: "{rounded.md}"
    padding: "0.5rem 1rem"
    height: "44px"
  card-surface:
    backgroundColor: "{colors.surface-dark}"
    textColor: "{colors.text-dark}"
    rounded: "{rounded.lg}"
    padding: "1.25rem"
  input-field:
    backgroundColor: "{colors.elevated-dark}"
    textColor: "{colors.text-dark}"
    rounded: "{rounded.md}"
    height: "44px"
  badge-pill:
    backgroundColor: "{colors.mint}"
    textColor: "{colors.text-dark}"
    rounded: "{rounded.full}"
    padding: "0.125rem 0.625rem"
---

# Design System: Bremspace Prism Enterprise

## Overview

**Creative North Star: "The Precision Workbench"**

Bremspace Prism pairs a calm, high-density backoffice workbench (dark-first in `resources/views/layouts/backoffice.blade.php`) with an airy, touch-first retail storefront (light-first in `resources/views/layouts/marketplace.blade.php`). Both zones share one semantic CSS token layer so color meaning, typography hierarchy, and touch ergonomics stay predictable across desktop cashiers and low-end mobile phones.

Visual noise is strictly pruned: solid opaque surfaces replace stacked translucent blurs, motion is scoped to GPU transforms and opacity under `250ms`, and contrast always hits WCAG AA across all 11 selectable themes.

**Key Characteristics:**
- Solid layered surfaces (`--up-bg-root`, `--up-bg-surface`, `--up-bg-surface-elevated`) with crisp `1px` borders
- Dual-zone theming via `.dark` class strategy and 11 CSS variable palettes in `resources/css/palettes.css`
- Optical hierarchy with tabular financial numerals (`tabular-nums`)
- Mobile-first ergonomics (`16px` input font size below `640px`, `>= 44px` interactive controls)

## Colors

The default precision palette centers on cool indigo ink backed by deep slate surfaces in backoffice dark mode and neutral slate paper in storefront light mode.

### Primary
- **Precision Indigo** (`#4F46E5` dark / `#4338CA` light): Primary action buttons, active navigation items, and focus rings; paired with palette-aware `--up-primary-fg` foreground ink.
- **Warm Amber Accent** (`#D97706`): Wholesale/tier highlights, secondary promotional callouts, and pending attention cues.

### Neutral
- **Obsidian Canvas & Surfaces** (`#090D16` root, `#0F172A` surface, `#141E33` elevated): Backoffice dark workspace canvas, cards, modals, and inputs.
- **Paper Canvas & Surfaces** (`#F1F5F9` root, `#FFFFFF` surface, `#F8FAFC` elevated): Storefront light workspace canvas and clean product cards.
- **Ink Ramp** (`#F8FAFC` / `#0F172A` primary text, `#94A3B8` / `#475569` secondary text): Maintains `>= 4.5:1` body contrast across themes.

### Semantic
- **Mint** (`#10B981`): Paid transactions, online status, active tiers, safe stock.
- **Amber** (`#F59E0B`): Pending approvals, low-stock warnings, offline sync queue.
- **Crimson Red** (`#EF4444`): Validation errors, out-of-stock alerts, destructive confirmations.

## Typography

**Display Font:** Plus Jakarta Sans (`--font-display`) with Instrument Sans fallback
**Body Font:** Instrument Sans (`--font-sans`)
**Mono Font:** JetBrains Mono (`--font-mono`)

**Character:** Compact humanist sans built for high-legibility SKU codes, Rupiah prices, and fast-scan receipts.

### Hierarchy
- **Display** (`700`, `1.5rem`, `1.25`): Section titles and hero headers (`-0.025em` tracking).
- **Headline** (`600`, `1.25rem`, `1.3`): Topbar page headings and modal dialog titles.
- **Body** (`400–500`, `1rem`, `1.5`): Form controls (`16px` on `<640px`), descriptions, and table rows.
- **Label** (`600`, `0.75rem`, `1.3`): Table headers, badges, shortcuts, and metadata (`>= 11px` floor).

## Layout

Backoffice uses a sticky sidebar shell (`md:240px` expanded, collapsible icon rail) with a 1-row topbar and scrolling main pane. Marketplace uses a sticky `64px` top header (`max-w-7xl`), main storefront container, and a floating bottom navigation pill below `768px`. Horizontal tables wrap inside `overflow-x-auto` containers or render dedicated mobile card slots (`md:hidden`).

## Elevation & Depth

**The Opaque Surface Rule.** Modals, drawers, sticky bars, and cards use solid surface tokens (`--up-bg-surface`) and hairline borders (`1px solid var(--up-border-subtle)`) instead of stacked `backdrop-blur` compositing layers. Scrims behind dialogs use flat `rgba(2, 6, 23, 0.65)`.

## Shapes

Interactive controls (`<x-ui.button>`, `<x-ui.input>`, `<x-ui.select>`) use `12px` (`rounded-xl`) corners. Structural containers (`<x-ui.card>`, `<x-ui.modal>`, `<x-ui.data-table>`) use `16px` (`rounded-2xl`). Pills and badges (`<x-ui.badge>`, `<x-ui.tier-badge>`) use `9999px` (`rounded-full`).

## Components

Canonical Blade components reside in `resources/views/components/ui/` (legacy `<x-prism.*>` paths forward transparently to their corresponding `<x-ui.*>` equivalents).
<!-- impeccable:design-map -->
Map: resources/views/components/ui/
Map: resources/views/components/ui/button.blade.php
Map: resources/views/components/ui/card.blade.php
Map: resources/views/components/ui/input.blade.php
Map: resources/views/components/ui/select.blade.php
Map: resources/views/components/ui/badge.blade.php
Map: resources/views/components/ui/data-table.blade.php
Map: resources/views/components/ui/modal.blade.php
Map: resources/views/components/ui/drawer.blade.php
Map: resources/views/components/ui/empty-state.blade.php
Map: resources/views/components/ui/skeleton.blade.php
Map: resources/views/components/ui/logo.blade.php
Map: resources/views/components/ui/sync-badge.blade.php
Map: resources/views/components/ui/searchable-select.blade.php

## Do's and Don'ts

### Do:
- **Do** mark new UI primitives with `.ui-v2` and use semantic `--up-*` surface/text tokens.
- **Do** enforce `text-base sm:text-sm` and `min-h-[44px] sm:min-h-[40px]` on mobile inputs, selects, and buttons.
- **Do** use left-accent borders (`border-l-2`) for alerts inside cards instead of nested bordered cards.
- **Do** pair `tabular-nums` on every price, stock count, invoice number, and timer.

### Don't:
- **Don't** add `backdrop-blur*` on cards, dropdowns, modals, or fixed mobile docks.
- **Don't** use `transition-all` or decorative `animate-ping`/`animate-pulse`/`animate-marquee`.
- **Don't** render functional UI copy below `11px` (`text-[10px]` / `text-[9px]`).
- **Don't** place unicode emoji glyphs in transactional ERP/UI labels; use crisp inline SVGs.
