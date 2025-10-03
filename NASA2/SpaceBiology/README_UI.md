## SpaceBiology Frontend UI (Tailwind + React)

### Overview
This folder introduces a modern, accessible UI built with TailwindCSS and React, styled to resemble a contemporary SaaS (Notion/Linear/Vercel style). It provides reusable primitives and composed components to quickly construct the dashboard, chatbot, and admin screens.

### Structure
- `frontend/assets/css/styles.css` – Tailwind entry and design utilities (btn, input, chip, card, badge, skeleton).
- `frontend/tailwind.config.cjs` – theme tokens synchronized with DESIGN_BRIEF.md.
- `frontend/ui/*` – UI primitives: Button, Input, Chip, Card, Modal, Skeleton, Badge, index.ts.
- `frontend/components/*` – Composed components: Navbar, SearchBar, FilterPanel, ResultCard, DetailsModal, Chatbot, ChartsPanel, AdminTable.
- `frontend/pages/*` – Example pages: Dashboard.tsx, Admin.tsx with responsive layouts.

### Usage
1. Install Tailwind and React in your build pipeline or integrate into your existing bundler.
2. Import `styles.css` in your entry file.
3. Compose pages from primitives and components.

### Accessibility
- Keyboard focus indicators, `aria-label`s, roles (search, dialog, table) used in components.
- Ensure contrast tokens meet WCAG AA; prefer `primary-600` for text on white.

### Responsiveness
- Grid-based 3-column desktop layout collapses to single-column on mobile.
- Filters become a side panel or accordion on smaller screens.



