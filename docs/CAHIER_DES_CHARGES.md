# ClientFlow | Cahier des charges

Phase 1 working draft · 14 December 2026

## Purpose and scope

ClientFlow helps a freelancer follow an engagement from the first client record to the final payment. The portfolio project should demonstrate how a React interface, a Laravel REST API and a relational database work together. A successful end-to-end demo follows one engagement, including what the client can see when they sign in.

## People and responsibilities

| Actor | What they need to do |
| --- | --- |
| Freelancer | Manage their own clients, projects, tasks, invoices and payments. Share project updates and see outstanding balances. |
| Client portal user | Sign in to view their own projects, shared files, invoices and payment history. Participate in project discussions. |
| Administrator | Manage account access and roles through an admin panel. Administrative permissions should be explicit. |

## Functional requirements and acceptance examples

| Area | Observable outcome |
| --- | --- |
| Authentication and authorization | A user can sign in and sign out. If freelancer A requests freelancer B’s project by its ID, the API denies access. |
| Client management | A freelancer can create, list, view, edit and delete a client. A client with dependent financial history cannot be deleted through ordinary CRUD. |
| Project management | A freelancer can open a project for a client, change its details and track its status. |
| Kanban | A freelancer can move a task to another column and reorder it. Reloading the board restores the saved status and order. |
| Invoices and PDF | A freelancer can prepare an itemized invoice and export an issued version as a PDF. The PDF shows the customer details and line prices captured at issue. |
| Payments | A freelancer can record multiple payments against an invoice. For a total of 1,000 and payments of 300 and 200, the balance is 500. |
| Dashboard | A freelancer can see project counts, unpaid balances and a chart of payments by month. The figures agree with the underlying records. |
| Notifications and email | Issuing an invoice to a linked portal client creates an in-app notification and queues an email to that user. |
| Files and comments | Authorized participants can attach files and comment on a project. A different client cannot retrieve the file through its download URL. |
| Client portal | A client can open their projects, discussions and issued invoices, and see recorded payments. An invoice draft stays private to the freelancer. |
| Admin panel | An admin can manage accounts. A portal user requesting the same admin action is denied by the API. |
| Presentation | The board and portal are usable on phone and desktop. Users can switch between light and dark themes. |

## Proposed business rules for the first version

These choices keep the first implementation small. Review them before creating tables.

- Each client record belongs to one freelancer. A client can exist before receiving a portal login. Each portal login links to at most one client record.
- Each project serves one client. Each invoice bills one project. A project may have several invoices, for example a deposit followed by a final invoice.
- Tasks, files and comments belong to a project. Project discussions and files are shared with that project's client. File contents live in application-managed storage. The database stores metadata and a storage key so Laravel can authorize a download.
- A draft invoice may be empty. Issuing it requires at least one line and captures the billing name, address and line amounts. Issued financial details are fixed so later edits to a client or project preserve the original invoice.
- Use one currency across the first workspace and fixed-point decimal amounts. Start with positive whole-unit quantities and prices, without tax, discounts, refunds or overpayments. A payment records funds already received. Collection through a payment gateway is outside this version.
- Calculate the outstanding balance from invoice lines and payments. Derive unpaid, partially paid and paid from that balance. Draft and issued describe the invoice lifecycle.

## Architecture and tools

| Part | Technology and reason |
| --- | --- |
| Browser | React with Vite renders views. React Router maps URLs to screens. Zustand holds shared interface state. Tailwind CSS, Lucide React and Recharts provide styling, icons and charts. |
| API | Axios sends HTTP requests. Laravel 12 on PHP 8.2 authenticates requests with Sanctum, validates inputs, checks access and returns JSON. DOMPDF renders invoice PDFs on the server. |
| Persistence | The target is MySQL using XAMPP. The inspected XAMPP distribution contains MariaDB 10.4.32. Confirm the engine before executing Phase 2 SQL. |
| Workflow | Postman exercises API endpoints independently of React. Git tracks changes and GitHub hosts the portfolio repository. |

Example journey for recording a payment: React sends the amount and date to the invoice's payment endpoint. Laravel verifies that the freelancer owns the invoice and that the payment fits the balance. It writes the payment in a transaction and returns the updated balance. React displays the server's answer. The database credentials stay on the server.

## Conceptual data model (MCD)

Read the business rules first. The numbers apply to **one instance of the subject** in each column. A minimum of zero means the relationship is optional for that subject.

| Relationship | For one subject on the left | For one subject on the right |
| --- | --- | --- |
| Freelancer owns client | A freelancer owns 0 to many clients | A client has exactly 1 owner |
| Portal user represents client | A portal user represents 0 or 1 client | A client has 0 or 1 portal login |
| Client commissions project | A client commissions 0 to many projects | A project serves exactly 1 client |
| Project contains task | A project contains 0 to many tasks | A task belongs to exactly 1 project |
| Project has comment or file | A project has 0 to many of each | Each comment or file belongs to exactly 1 project |
| User contributes comment or file | A user contributes 0 to many of each | Each contribution has exactly 1 author or uploader |
| Project is billed on invoice | A project has 0 to many invoices | An invoice bills exactly 1 project |
| Invoice contains item | A draft has 0 to many items, an issued invoice has 1 to many | An item belongs to exactly 1 invoice |
| Invoice receives payment | An invoice receives 0 to many payments | A payment applies to exactly 1 invoice |
| User receives notification | A user receives 0 to many notifications | A notification has exactly 1 recipient |

## Logical data model (MLD)

First-pass relation signatures. PK means primary key, FK means foreign key, and ? means optional. Names and screen-specific fields can evolve during design review.

| Relation | Primary key | Foreign keys | Other representative attributes |
| --- | --- | --- | --- |
| users | id | — | name, email (unique), password_hash, role, account_status |
| clients | id | owner_id → users.id, portal_user_id? → users.id (unique when present) | display_name, contact_email, billing_address |
| projects | id | client_id → clients.id | name, status, due_date? |
| tasks | id | project_id → projects.id | title, status, position, due_date? |
| comments | id | project_id → projects.id, author_id → users.id | body, created_at |
| files | id | project_id → projects.id, uploader_id → users.id | storage_key, original_name, media_type, size_bytes |
| invoices | id | project_id → projects.id | invoice_number (unique), issue_state, issued_at?, due_date?, currency, billed_name?, billed_address? |
| invoice_items | id | invoice_id → invoices.id | description, quantity, unit_price |
| payments | id | invoice_id → invoices.id | amount, paid_on, reference? |
| notifications | id | recipient_id → users.id | type, payload, created_at, read_at? |

Foreign keys enforce the existence of a referenced row. Additional rules require other checks. For example, a valid user ID alone does not prove that its owner has the freelancer role. Laravel must check the role and the authenticated user's access. Issuing an invoice must check its items as part of the issue operation.

## A small worked example

| Fact | Example values |
| --- | --- |
| Client | id 7, Atlas Studio |
| Project | id 42, client_id 7, Website redesign |
| Invoice | id 18, project_id 42 |
| Item | id 81, invoice_id 18, Design, quantity 2, unit price 500.00 |
| First payment | id 91, invoice_id 18, amount 300.00 |
| Second payment | id 92, invoice_id 18, amount 200.00 |

Each row has its own identity. The repeated invoice_id on the two payments tells us which invoice received both. The total is 2 × 500.00 = 1,000.00. The balance is 1,000.00 − 300.00 − 200.00 = 500.00. A future SQL lesson will retrieve these facts before we express the same query in Eloquent.
