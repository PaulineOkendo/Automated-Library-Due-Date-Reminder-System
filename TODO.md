# Library UI Redesign — Library-Themed Design System

## Phase 1 — Design tokens, landing, header, auth ✅
- [x] 1. Create `src/css/theme.css` — design tokens (colors, typography, spacing, radii, shadows, buttons, cards, badges, nav, alerts, inputs, tables)
- [x] 2. Rebuild `src/index.php` — landing page (hero w/ SVG motif, feature cards, footer)
- [x] 3. Update `src/header.php` + `src/css/header_style.css` — navy header, serif wordmark
- [x] 4. Update `src/css/form_styles.css`, `src/css/global_styles.css`, `src/css/index_style.css` — theme tokens
- [x] 5. Update `member/index.php` (login), `member/register.php` (signup) — themed card layout
- [x] 6. Update `librarian/index.php` (login) — themed card layout

## Phase 2 — Member pages ✅
- [x] 7. Update `member/header_member.php` + `member/css/header_member_style.css` — navy header, dropdown, badge
- [x] 8. Update `member/home.php` (catalog) + `member/css/home_style.css` — themed table/title
- [x] 9. Update `member/my_books.php` + `member/css/my_books_style.css` — themed table
- [x] 10. Update `member/css/index_style.css`, `member/css/register_style.css` — themed icons
- [x] 11. Update `src/css/custom_checkbox_style.css`, `custom_radio_button_style.css` — navy/maroon/gold controls

## Phase 3 — Librarian pages ✅
- [x] 12. Update `librarian/header_librarian.php` + `librarian/css/header_librarian_style.css` — navy header
- [x] 13. Update `librarian/home.php` + `librarian/css/home_style.css` — themed dashboard buttons
- [x] 14. Update `librarian/pending_registrations.php` + `pending_registrations_style.css`
- [x] 15. Update `librarian/pending_book_requests.php` + `pending_book_requests_style.css`
- [x] 16. Update `librarian/insert_book.php` + `insert_book_style.css`
- [x] 17. Update `librarian/update_copies.php` + `update_copies_style.css`
- [x] 18. Update `librarian/overdue_books.php`, `due_handler.php`, `borrowing_history.php`, `due_date_reports.php`

## Phase 4 — Style guide ✅
- [x] 19. Create `styleguide.html` — colors, type scale, component states

## Reverting Admin Portal ✅
- [x] Remove `src/admin/` directory (all admin pages + CSS)
- [x] Remove `db/migration_admin.sql`, `test_admin_hash.php`, `run_migration.php`, `diag.php`, `null`, `verify.php`
- [x] Remove admin nav link from `src/header.php`
- [x] Remove admin session redirect from `src/index.php` and `src/verify_logged_out.php`
- [x] Remove admin CTA / footer link from `src/index.php` landing page
- [x] Verified landing page loads with no admin references (Member + Librarian only)

## Status
**COMPLETE** ✅ — System restored without the admin portal. Library-themed redesign retained for member/librarian/landing pages.

## Setup / Run
1. Apply migrations:
   - `mysql -u root library_db < db/migration_id_pool.sql`
   - `mysql -u root library_db < db/migration_reminder_tables.sql`
2. Open `http://localhost/SmartLibrary/src/` in a browser.
