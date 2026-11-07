# Feature Design: Vercel-Style Dark Mode (SI-PENAMI)

- **Date:** 2026-11-08
- **Status:** Approved
- **Scope:** Full-app dark mode implementation adhering strictly to the Vercel Design Language (`DESIGN.md`).

---

## 1. Problem Statement
SI-PENAMI currently uses a light monochrome theme (`#ffffff` and `#fafafa`). Users require a dark mode toggle to reduce eye strain during prolonged evaluation and reporting sessions, while maintaining the minimal developer-platform aesthetic of Vercel (pure black surfaces, subtle hairlines, crisp typography, and no flashy colors).

---

## 2. Design Specifications & Token Mapping

### Color System (Vercel Obsidian Palette)

| Token / Concept | Light Mode (`:root`) | Dark Mode (`html.dark`) | Tailwind Classes |
|---|---|---|---|
| **App Background** | `#fafafa` | `#000000` | `bg-[#fafafa] dark:bg-[#000000]` |
| **Card / Sidebar Surface** | `#ffffff` | `#0a0a0a` | `bg-white dark:bg-[#0a0a0a]` |
| **Inset / Input Surface** | `#f5f5f5` | `#141414` | `bg-[#f5f5f5] dark:bg-[#141414]` |
| **Hairline Borders** | `#ebebeb` | `#262626` | `border-[#ebebeb] dark:border-[#262626]` |
| **Strong Borders / Focus** | `#a1a1a1` | `#404040` | `border-[#a1a1a1] dark:border-[#404040]` |
| **Primary Ink (Headings)** | `#171717` | `#ededed` | `text-[#171717] dark:text-[#ededed]` |
| **Body Text** | `#4d4d4d` | `#a1a1a1` | `text-[#4d4d4d] dark:text-[#a1a1a1]` |
| **Muted Text / Labels** | `#888888` | `#707070` | `text-[#888888] dark:text-[#707070]` |
| **Primary Button CTA** | `#171717` (white text) | `#ffffff` (black text) | `bg-[#171717] text-white dark:bg-white dark:text-black` |
| **Secondary Button** | `#ffffff` (dark border) | `#0a0a0a` (dark border) | `bg-white dark:bg-[#0a0a0a] border-[#ebebeb] dark:border-[#262626]` |
| **Link / Accent Blue** | `#0070f3` | `#0070f3` | `text-[#0070f3]` |
| **Print Output (PDF)** | `#ffffff` | `#ffffff` | Forced light mode for official printed paper |

---

## 3. Architecture & Anti-FOUC Execution

### A. Blocking `<head>` Script
An inline blocking script is executed in `<head>` before any DOM render:
```javascript
(function() {
    const saved = localStorage.getItem('theme');
    const systemDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    if (saved === 'dark' || (!saved && systemDark) || (saved === 'system' && systemDark)) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
})();
```

### B. Tailwind CSS Configuration
In `resources/css/app.css`:
```css
@import 'tailwindcss';
@variant dark (&:where(.dark, .dark *));
```

### C. 3-State Theme Controller
A modular JavaScript controller handles transitions between `system`, `light`, and `dark`:
- Updates `localStorage.setItem('theme', mode)`.
- Evaluates system media queries dynamically with `window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', ...)`.
- Highlights active state in the UI segmented control.

---

## 4. UI Components

### Segmented Theme Switcher
Placed at the bottom of the sidebar (above user account profile) and in the mobile drawer:
- **System**: Monitor icon `<svg>`
- **Light**: Sun icon `<svg>`
- **Dark**: Moon icon `<svg>`
- Enclosed in a compact pill container: `h-8 bg-[#f5f5f5] dark:bg-[#141414] p-0.5 rounded-md border border-[#ebebeb] dark:border-[#262626] flex items-center justify-between text-xs`

---

## 5. View Coverage Checklist
1. `layouts/app.blade.php`: Sidebar, topbar, mobile drawer, toasts, footer.
2. `dashboard/index.blade.php`: Overview stat cards, top performer leaderboard.
3. `criteria/index.blade.php` & `criteria/form.blade.php`: ROC weights, ranking badges, forms.
4. `mitras/index.blade.php` & `mitras/form.blade.php`: Mitra list, status tags, form inputs.
5. `periods/index.blade.php`: Active badges, period cards.
6. `evaluations/index.blade.php`: Dynamic matrix grid, scoring inputs.
7. `calculations/show.blade.php`: Transparency matrices (X, R, V).
8. `reports/index.blade.php`: Final ranking list, filters.
9. `auth/login.blade.php`: Minimalist login card.
10. `reports/print.blade.php`: Untouched / explicit `@media print` ensuring black text on crisp white paper.

---

## 6. Verification & Testing
- Run `npm run build` to compile Tailwind styles.
- Execute Pest test suite (`php artisan test`) ensuring all 14 tests remain passing.
- Test manual theme toggle in browser: verify instant switch without page reload and persist across navigations.
