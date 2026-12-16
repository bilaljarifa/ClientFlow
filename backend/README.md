# ClientFlow API

The Laravel 12 backend supports bearer-token login, client management, project tracking and a Kanban board for each project. Each freelancer can manage their own clients and track each client's projects. A client with a project stays on record.

## Local setup

Run these commands from the `backend` folder in PowerShell with PHP 8.2+, PDO SQLite and Composer installed. On a fresh checkout, create the local environment file and database once.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate
php artisan clientflow:freelancer you@example.com
php artisan serve
```

The account command prompts for your name and password. SQLite keeps the default setup self-contained. To use MySQL, configure `DB_CONNECTION=mysql` and the connection fields in `.env`, then run migrations against a fresh application database such as `clientflow_app`. The standalone SQL exercises use their own `clientflow` database.

## API

Send JSON to `POST /api/login` with `email` and `password`. Use the returned token in the `Authorization: Bearer <token>` header. Tokens expire after one day. `POST /api/logout` revokes the current token.

| Method | Path | Result |
| --- | --- | --- |
| GET | /api/clients | Paginated clients owned by the signed-in freelancer |
| POST | /api/clients | Create a client with a required display_name and optional contact_email and billing_address |
| GET | /api/clients/{id} | Read one owned client |
| PATCH | /api/clients/{id} | Update the supplied fields |
| DELETE | /api/clients/{id} | Delete an unused client, or return 409 if a project depends on it |
| GET | /api/clients/{client}/projects | List the client's projects, 25 per page |
| POST | /api/clients/{client}/projects | Create a project for the client |
| GET | /api/clients/{client}/projects/{project} | Read a project belonging to the client |
| PATCH | /api/clients/{client}/projects/{project} | Edit the name, status or due date |

To open Omar's logo project, send `{"name":"Logo design"}` to the project collection for Omar's client ID. The status defaults to `planned`. Send `{"status":"in_progress","due_date":"2027-01-15"}` to the returned project's URL to start work and set a deadline. Use `completed` to finish the project or `null` to clear the due date.

For example, a request to `GET /api/clients` enters through `routes/api.php`. Sanctum resolves the bearer token, middleware checks the account status and role, and `ClientController::index` queries the signed-in user's clients. The API returns the page as JSON.

Run `php artisan test` for the in-memory SQLite feature tests and `php artisan route:list --path=api` to inspect the endpoints.

### Project task board

The board URL is `/api/clients/{client}/projects/{project}/tasks`. All three endpoints require an active freelancer who owns the client.

| Request | Result |
| --- | --- |
| GET the board URL | Returns all tasks in `data.todo`, `data.in_progress` and `data.done`, in saved order. Empty columns return empty arrays. |
| POST to the board URL | Appends a task to the chosen column. Send a required `title`, an optional `status` (defaults to `todo`) and an optional `due_date` in YYYY-MM-DD format. |
| PATCH the board URL followed by `/{task}/move` | Moves the task to the supplied `status` and final zero-based `position`. |

For example, create a task with `{"title":"Send proofs"}`. To move it to the top of Done, send `{"status":"done","position":0}` to its move endpoint. To reorder a task within Done, send the same status with the desired final position. A position beyond the end of the destination column returns HTTP 422 and preserves the saved board.

### Draft invoices

Use `/api/clients/{client}/projects/{project}/invoices` with the owning freelancer's bearer token. `GET` lists the project's invoices in pages of 25. `POST` creates a draft with a generated invoice number. An empty JSON object creates an empty draft.

```json
{
  "due_date": "2027-01-31",
  "items": [
    {"description": "Logo concepts", "quantity": 2, "unit_price": "500.00"}
  ]
}
```

This example returns a line total and invoice total of `"1000.00"`. Quantities and unit prices are positive whole units. All amounts in responses use decimal strings with two places. The workspace currency is MAD, configured in `config/billing.php` and recorded on each invoice at creation.

Append `/{invoice}` to read an invoice with `GET` or edit a draft with `PATCH`. Omitted fields keep their values. An `items` array replaces the full list in order, and an empty array clears it. Set `due_date` to `null` to remove the deadline. An invalid update returns HTTP 422 and preserves the draft. An attempt to edit an issued invoice returns HTTP 409.

### Issue an invoice and export a PDF

From the owning freelancer's account, send `POST` to the invoice URL followed by `/issue`. The invoice needs at least one line and the client needs a billing name and address. The API captures those details and the issue time, and locks the invoice and its lines against further edits. Repeating the request returns the same issued invoice.

Send `GET` to the invoice URL followed by `/pdf` to download the issued invoice. The PDF uses the saved billing details, quantities, unit prices and totals. A draft returns HTTP 409.

Issuing an invoice to a client linked to an active portal account creates an inbox entry for that account and queues a plain-text email. Signed-in active users can read their own paginated inbox with `GET /api/notifications`. Unlinked clients can still be billed.

Run `php artisan queue:work database` to process the mail queue. The default local mailer writes messages to the application log. Use the application database for the database queue so the invoice, notification and mail job commit in one transaction.
