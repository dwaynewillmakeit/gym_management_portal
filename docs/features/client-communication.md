# Feature: MVP 14 — Client communication

**Status:** Complete (2026-12-03)

## User outcome
Staff produce PDF membership receipts and PDF progress reports, and contact a client by email
(receipt, progress report, expiry reminder or a free-text message, PDFs attached) or by opening
WhatsApp with the message ready to send. Every message is recorded on the client's profile.

## Confirmed requirements (product owner, 2026-12-03)
- Message types (C71): PDF membership receipts, PDF progress reports, expiry reminders, free-text
  messages.
- Channels (C72): email through the gym's SMTP account, plus WhatsApp click-to-chat links
  (`wa.me`) that open WhatsApp on the staff member's device with the text filled in; the app
  sends nothing through WhatsApp itself and no SMS provider is used (O14 stays open for
  app-sent SMS / WhatsApp).
- Reminders (C73): manual only; staff press "Send reminder"; no scheduler task.
- Design (C74): built from existing Sneat patterns (buttons, modals, tables); simple PDF layouts.
- Package (C75): `barryvdh/laravel-dompdf` (pure PHP, installed by the user).

## Business rules
- Permissions (R52): `view client messages` (message history), `send client messages` (needs the
  view permission too). Each type also needs access to its content: receipt = view the
  membership + `view payment records`; progress report = `viewProgress` on the client (sections
  follow the sender's permissions); reminder and message = view the client. Trainer role gets
  neither permission by default.
- Receipts (R54): one per membership with a non-deleted payment; number `R-` + payment id padded
  to 6 digits; shows gym details from `config/gym.php`, client, plan, period, amount, method,
  date paid, reference, received by, and any refund.
- Email: needs a client email address; subject up to 150 characters, message up to 2000;
  receipt / progress emails attach the PDF; sent immediately over SMTP (no queue). A failed send
  is logged as failed with a short error and the user is told; nothing is retried automatically.
- WhatsApp (R54): only for reminders and free-text messages (no attachments); needs a usable
  phone number: Jamaican numbers are normalised to `1876…` (7 digits → `1876` + number, 10 digits
  → `1` + number, 11 digits starting `1` kept); otherwise no WhatsApp button. Logged as "opened"
  because the app can't confirm it was sent.
- Log (R53): every email (sent / failed) and every WhatsApp opening creates a `client_messages`
  row (type, channel, recipient, subject, body, attachment name, status, error, sent by, time);
  never edited or deleted.
- Reminders: only for active (including expiring) memberships; the default text names the plan
  and end date and is editable; the membership page shows when the last reminder went out.

## Acceptance criteria
- [x] Receipt PDF downloads from the membership page; 403 without access.
- [x] Progress PDF downloads from the progress page for the chosen period.
- [x] Email receipt / progress / reminder / message: sent with the right attachment and logged;
      missing email or invalid input shows an error; an SMTP failure is logged as failed and
      reported.
- [x] WhatsApp link opens with the message for reminders and messages; logged as opened.
- [x] Message history on the client profile, paginated, only with `view client messages`.
- [x] All pages and actions 403 without the permissions; client visibility respected.

## Deferred
- App-sent SMS / WhatsApp through a provider (O14), automatic reminders from the scheduler,
  bulk messages, message templates managed in the UI, delivery / read tracking.

## Dependencies
- MVP 01 (memberships, payments), MVP 02 (client email optional), MVP 12 (progress figures),
  MVP 13 (refunds on receipts). Decisions C71–C75, R52–R54.

## UI approach
- Direct implementation (C74). Reference screens: membership page (buttons + modal), client
  profile cards (history), progress page header.

## Implementation
- Migration `2026_12_03_000018_create_client_messages_table`; `App\Models\ClientMessage`;
  `Client::messages()`; `Membership::hasReceipt()`.
- `PermissionSeeder`: `view client messages`, `send client messages`. `ClientMessagePolicy`,
  `MembershipPolicy::viewReceipt`.
- `Support\Documents\{ReceiptPdf, ProgressPdf}`, `resources/views/documents/{layout, receipt,
  progress}`, `Http\Controllers\DocumentController`; routes `memberships.receipt`,
  `clients.progress.pdf`.
- `Actions\Communication\SendClientMessage`, `Mail\ClientMessageMail`,
  `resources/views/emails/client-message{,-text}`, `Support\Communication\{WhatsApp, Templates}`.
- `Livewire\Communication\{Compose, ClientMessages}` and views; embedded in
  `membership/show`, `progress/client-progress`, `client/show`. Error flash in `layouts/app`.
- `config/gym.php`: `name`, `address`, `phone`, `email` (`GYM_*`), WhatsApp codes.
- Tests: `tests/Feature/Communication/ClientCommunicationTest.php` (11).

## Verification
- `php artisan test`: 407 passed, 0 failed (in-memory SQLite, `Mail::fake`).
- Receipt and progress PDFs rendered from the scratch database and inspected (layout correct,
  about 25 KB each after enabling font subsetting).
- Browser check on the scratch database as Admin with the `array` mailer: membership page buttons,
  reminder sent and noted, client Messages card, WhatsApp link built and logged (`window.open`
  stubbed), progress page PDF / email follow the period, mobile layout. Fixed during the check:
  greeting used "Dr." as a first name; history table too wide.
- Not verified: delivery through a real SMTP server (needs the gym's credentials in `.env`),
  WhatsApp itself, MySQL.

## Known limitations
- Emails are sent during the request; a slow mail server makes the button wait. No retry queue.
- WhatsApp messages are only "opened": staff must press send in WhatsApp, and the app can't see
  whether they did.
- The Membership Overview's expiring list doesn't show reminders; the membership page does.
