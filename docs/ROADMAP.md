# ClientFlow | Learning roadmap

Check off a lesson after the learner practices it and confirms readiness to continue. The indented checkboxes in Phase 1 track individual deliverables.

- [ ] **Phase 1 · Cahier des charges and database design**
  - [x] Inspect the local development environment.
  - [x] Draft the product brief, acceptance examples, business rules, MCD and MLD in [the cahier des charges](CAHIER_DES_CHARGES.md).
  - [x] Practice the one-client-to-many-projects relationship using Omar's logo and website.
  - [ ] Review the remaining business assumptions and practice identifying foreign keys.
  - [ ] Confirm Phase 1 and approve moving on.
- [ ] **Phase 2 · SQL revision and relationships** — Choose the local database engine, then practice raw SQL with keys, joins and aggregates.
  - [ ] Write a first SELECT for Omar's website in [the SQL exercise](sql/01-first-project.sql).
  - [ ] Run the [database creation script](sql/02-create-clientflow.sql) and verify that `clientflow` appears in phpMyAdmin.
  - [ ] Create the [users table](sql/03-create-users.sql) and identify its primary key in the output of `DESCRIBE users`.
  - [ ] Create the [clients table](sql/04-create-clients.sql) and explain why several clients can share one owner_id.
  - [ ] Create the [projects table](sql/05-create-projects.sql) and identify which client_id two projects for the same client share.
  - [ ] Create the [tasks table](sql/06-create-tasks.sql) and identify which field changes when a task moves to Done.
  - [x] Prepare the [complete ClientFlow schema](sql/clientflow.sql) and check all ten table declarations and twelve foreign key references.
  - [ ] Import the complete schema in phpMyAdmin and verify the ten tables in the Structure tab.
  - [ ] Run [Omar's first project](sql/07-omar-project.sql) and explain how the JOIN connects the project to Omar.
- [ ] **Phase 3 · Laravel installation and architecture** — Set up the backend and trace a request from route to response.
- [ ] **Phase 4 · Migrations, models, factories and seeders** — Implement the reviewed schema and map familiar SQL operations to Eloquent.
- [ ] **Phase 5 · REST APIs and Postman** — Design endpoints, validate requests and test responses.
- [ ] **Phase 6 · Authentication and authorization** — Add Sanctum, roles and ownership checks.
- [ ] **Phase 7 · React fundamentals and setup** — Build screens, forms, routing and shared UI state.
- [ ] **Phase 8 · Connecting React with Laravel** — Use Axios and handle loading, validation and session state.
- [ ] **Phase 9 · CRUD and business features** — Build the client-to-payment workflow, Kanban, PDF export, files, comments, notifications, emails, client portal and admin panel. Verify responsive layouts and both themes.
- [ ] **Phase 10 · Advanced SQL and dashboard analytics** — Compute reliable statistics in SQL and display them in charts.
- [ ] **Phase 11 · Testing, optimization and security** — Test financial rules and access boundaries, then measure and tune slow queries.
- [ ] **Phase 12 · GitHub and deployment** — Publish the portfolio repository and deploy the working application.

## Implementation progress

- Verified the complete SQL schema on an isolated MySQL 8.0.44 instance. It created ten tables and twelve foreign keys. Omar's project query returned `Omar / Logo design / planned`, and the transaction rolled back its sample records.
- Built the [Laravel backend](../backend/README.md) with Sanctum login and logout, freelancer account creation and client CRUD. Feature tests exercise owner isolation, disabled accounts and deletion protection for clients with projects. The local API uses SQLite while the existing MySQL service requires sign-in.
- Added project creation, listing and updates under each client. Feature tests cover Omar's two projects, saved status and due dates, and access checks for both the freelancer and the client in the URL.
- Added the project task board API. A freelancer can add tasks, move them between columns, and reorder them within a column. Feature tests reload the board after moves and check owner, client and project access.
- Added freelancer-only draft invoices per project, with ordered line items, due dates, exact totals and atomic edits.
- Added invoice issuing, PDF downloads and a recipient-scoped inbox. Issuing preserves the customer's billing details and queues one email for a linked active portal user. Recording payments is the next billing milestone.

## Environment inspection · 14 December 2026

| Component | Observed locally |
| --- | --- |
| Workspace | Empty at the start of Phase 1. No project or Git repository present in the workspace directory. |
| PHP CLI | XAMPP PHP 8.2.12. PDO, pdo_mysql, mbstring, openssl, curl, dom, fileinfo and xml are loaded. |
| Composer | 2.8.12 using XAMPP PHP |
| Database | XAMPP client and server binaries report MariaDB 10.4.32. Two mysqld processes were visible. Their paths, ports and connectivity were not verified. |
| Apache | XAMPP Control Panel present. No httpd process observed at inspection time. |
| JavaScript tools | Node.js 22.19.0 and npm 10.9.3 |
| Git | 2.51.1.windows.1 |
| Postman and GitHub CLI | Neither command was found on PATH. The two checked Postman desktop install paths were absent. |
