## Execution Strategy for OpenCode (Seaglass Alpha Free)

Because this project is large, do not attempt to redesign all pages in a single execution.

### Phase 1 — Audit
- Inspect the current project structure, Blade templates, CSS, JavaScript, routes, and existing UI components.
- Review `prd.md`, `design.md`, and `tasklist.md`.
- Identify inconsistencies in the current UI.
- Do not modify any files during the audit.
- Provide a short summary of the findings and proposed implementation plan.

### Phase 2 — Design System & Admin Dashboard
- Create a consistent Navy Blue design system.
- Establish reusable layouts, CSS variables, buttons, cards, tables, forms, sidebar, navbar, and theme toggle.
- Implement Light Mode and Dark Mode.
- Redesign the Admin/Pemilik Kost dashboard first.
- Make sure the dashboard looks polished, modern, clean, and responsive.

### Phase 3 — Shared Layouts
- Apply the design system to the Admin/Pemilik Kost layout.
- Apply the design system to the Penghuni layout.
- Apply consistent navigation, spacing, typography, icons, and theme behavior.
- Ensure responsive behavior on mobile, tablet, and desktop.

### Phase 4 — Remaining Pages
Implement the redesign in small groups of pages.
Do not modify unrelated pages or backend logic.
After completing each group, review the changes before proceeding.

### Phase 5 — Verification
- Check for broken layouts, missing styles, and inconsistent components.
- Verify Light Mode and Dark Mode.
- Verify responsive layouts.
- Run relevant Laravel tests and build commands if applicable.
- Fix issues caused by the redesign.

### Strict Rules
- Do not rebuild the project from scratch.
- Do not replace Bootstrap 5 with Tailwind.
- Do not change existing database schemas, routes, business logic, authentication, authorization, or application features unless explicitly required.
- Do not delete existing functionality to simplify the redesign.
- Do not generate fake data to replace actual application data.
- Reuse existing components and architecture whenever possible.
- Keep the code maintainable and avoid unnecessary duplication.
- Complete one phase at a time and report the completed work before proceeding to the next phase.