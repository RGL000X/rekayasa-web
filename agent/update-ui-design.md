# eM-Kost UI/UX Redesign — Navy Blue Design System

Act as a senior UI/UX designer and Laravel Blade frontend engineer. Your task is to redesign and improve the visual quality of the existing eM-Kost web application. The current implementation works functionally, but its UI looks inconsistent, poorly arranged, and visually unpolished.

## 1. Design Reference

Use the local `index.html` KosManager prototype as the visual inspiration for dashboard layout, spacing, card design, navigation, typography, and topbar actions. Adapt its components to the live Laravel app; do not copy its demo data or JavaScript CRUD.

Do not copy it literally. Adapt its visual style into the existing eM-Kost application using Bootstrap 5.

## 2. Design Direction

Create a modern, premium-looking, clean, and professional property management web application.

- Primary theme: Navy Blue (`#144272`) with navy-soft surfaces.
- Support Light Mode and Dark Mode.
- Use a consistent design system across ALL pages and user roles.
- Prioritize visual hierarchy, whitespace, alignment, readability, and usability.
- Avoid cluttered layouts, excessive borders, unnecessary shadows, inconsistent spacing, oversized elements, and generic Bootstrap default styling.
- Use subtle rounded corners, restrained shadows, clean typography, and balanced spacing.
- Use professional icons consistently (Bootstrap Icons or another icon library already available).
- Do not use emojis as interface icons.
- The design should look like a polished SaaS property management product.

## 3. Color System

Create reusable CSS design tokens.

Light Mode:
- Primary Navy: #144272
- Primary Hover: #0E3358
- Background: clean light gray or off-white.
- Surface: white.
- Text: dark slate.
- Muted text: gray.
- Borders: subtle neutral gray.
- Success, warning, danger, and info colors should be subtle and accessible.

Dark Mode:
- Background: deep navy/slate, not pure black.
- Surface: slightly lighter dark navy.
- Primary: maintain Navy Blue identity with appropriate contrast.
- Text: readable off-white.
- Muted text: accessible gray.
- Borders: subtle dark gray.
- Status colors must remain distinguishable.

Use CSS variables for all major colors, surfaces, borders, shadows, text, and component styling. Dark mode must be implemented systematically, not through scattered CSS overrides.

## 4. Shared Layout and Design System

Create a reusable layout and consistent UI components across the application.

Admin/Pemilik and Penghuni dashboards should use:
- A clean sidebar navigation.
- A compact top navigation bar.
- Page title and breadcrumb where appropriate.
- Notification icon with unread indicator.
- User profile dropdown.
- Light/Dark mode toggle.
- Responsive sidebar that collapses or becomes offcanvas on mobile.
- Consistent page content width and spacing.
- Consistent cards, tables, forms, buttons, modals, alerts, and status badges.

The sidebar should look modern, organized, and visually balanced. Active menu items must be clearly identifiable without looking overly decorative.

Public and Calon Penghuni pages should use a consistent public navigation layout while maintaining the same visual identity, typography, color palette, and component design.

## 5. Dashboard Design

Use the provided reference primarily to redesign the dashboard.

Admin/Pemilik Dashboard:
- Create a visually polished overview dashboard.
- Arrange KPI cards in a clean responsive grid.
- Use meaningful icons and subtle visual indicators.
- Include room availability overview.
- Include booking review summary.
- Include payment verification summary.
- Include complaint management summary.
- Include recent activities or relevant tables if existing functionality/data supports them.
- Include financial summaries only using existing data and calculations.
- Avoid adding fake operational data or unsupported functionality.

Penghuni Dashboard:
- Show current room/residency information.
- Show payment status and upcoming due dates.
- Show relevant notifications.
- Show recent transaction history.
- Show complaint status.
- Use clear sections and cards instead of one crowded page.

Calon Penghuni Dashboard:
- Make the dashboard welcoming and easy to navigate.
- Highlight available rooms.
- Show the user's booking application status.
- Provide clear actions to browse rooms and view booking details.
- Use clean room cards and informative status indicators.

## 6. Redesign All Existing Pages

Apply the same design system to every existing page, not just the dashboard.

Pages include, based on the existing application and PRD:

- Public home page.
- Room catalog.
- Room detail.
- Facilities.
- Location.
- Login.
- Registration.
- Forgot password and password reset.
- Booking application.
- Booking status and details.
- Admin dashboard.
- Room management.
- Facility management.
- Resident management.
- Booking management and approval.
- Invoice management.
- Payment verification.
- Financial reports.
- Tenant dashboard.
- Tenant payment and invoice pages.
- Transaction history.
- Complaint submission and complaint management.
- Notifications.
- Prospective tenant dashboard.
- Any other existing page discovered during the project audit.

Ensure each page has consistent spacing, typography, button styling, forms, tables, status indicators, and responsive behavior.

## 7. Forms, Tables, and Components

Forms:
- Modern input styling.
- Clear labels and helper text.
- Consistent input heights.
- Proper spacing between fields.
- Clean validation errors.
- Modern file upload styling where applicable.
- Responsive form layouts.

Tables:
- Clean headers.
- Comfortable row spacing.
- Consistent status badges.
- Responsive horizontal scrolling where necessary.
- Clear action buttons.
- Avoid unnecessarily dense tables.

Cards:
- Consistent padding and border radius.
- Clear visual hierarchy.
- Subtle shadows or borders.
- No excessive decoration.

Buttons:
- Consistent size and spacing.
- Clear primary, secondary, danger, and outline styles.
- Consistent hover and focus states.
- Avoid oversized buttons unless appropriate.

## 8. Light and Dark Mode

Implement a functional Light/Dark Mode toggle.

Requirements:
- Toggle must work across all application pages.
- Theme styles must cover sidebar, navbar, cards, forms, tables, dropdowns, modals, alerts, and other components.
- Persist the selected theme across page reloads and navigation.
- Avoid flash of the wrong theme when loading pages, where practical.
- Use a consistent icon and interaction for the theme toggle.
- Ensure contrast and readability in both modes.

## 9. Technical Constraints

- Existing project: Laravel 11.
- Frontend: Blade templates and Bootstrap 5.
- Use existing project architecture and assets where possible.
- Reuse shared layouts and partials.
- Avoid duplicating CSS and markup across pages.
- Create reusable components or Blade partials for recurring UI elements.
- Do not replace Bootstrap 5 with Tailwind CSS.
- Do not introduce a new frontend framework unless explicitly approved.
- Do not modify business logic, database schema, routes, authentication, authorization, or core functionality just to improve the UI.
- Do not remove existing features.
- Do not use fake data to replace actual database data.
- Keep the application compatible with the existing Laravel implementation.

## 10. Implementation Workflow

1. Audit the current Laravel Blade layouts, views, CSS, JavaScript, routes, and existing UI.
2. Identify inconsistencies and duplicated styling.
3. Establish a shared Navy Blue design system and reusable components.
4. Redesign the main dashboard first as the visual reference for the entire application.
5. Once the dashboard design is established, apply the same design system to all remaining pages.
6. Refactor shared layouts and components where appropriate.
7. Implement functional Light/Dark Mode.
8. Verify responsiveness on desktop, tablet, and mobile.
9. Run existing tests and frontend build commands.
10. Fix visual or implementation issues without breaking existing features.

## 11. Quality Standards

The final UI must feel like a professionally designed SaaS application, not a basic CRUD website or default Bootstrap template.

Prioritize:
- Consistency across every page.
- Professional dashboard composition.
- Balanced spacing.
- Clear visual hierarchy.
- Clean typography.
- Responsive layouts.
- Accessible contrast.
- Functional interactions.
- Reusable code.
- Maintainable CSS.
- Preserving existing application functionality.

Use the dashboard as the primary visual benchmark. Every other page should feel like it belongs to the same application.

Before finishing, review the implemented pages and fix visual inconsistencies, awkward spacing, overflowing elements, broken dark mode, and inconsistent component styles.

Do not stop after redesigning the dashboard. Apply the established design system to the entire application.