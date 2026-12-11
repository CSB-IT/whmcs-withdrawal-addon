# Withdrawal from Contract (`withdrawal`)

A WHMCS addon that provides the online withdrawal function: customers can withdraw from a contract (service, addon, or a whole order) in the client area, and get an acknowledgement of receipt by e-mail. The module receives, stores and acknowledges the statements and opens a ticket for staff. **It never cancels, suspends, deletes or refunds anything:** staff do that by hand from the ticket and the addon page.

Public, stable address (for your terms of service): **`https://<your-whmcs>/index.php?m=withdrawal`**

It was written for a Hungarian hosting provider and is shared as it is: the client area speaks Hungarian, English, German and Slovenian, and the legal notes below follow the EU directive and the Hungarian decree. This is not legal advice: check that the module fits your own terms of service and jurisdiction.

## Legal basis

- Directive 2011/83/EU Article 11a, inserted by Directive (EU) 2023/2673 Art. 1(3), applicable from 19 June 2026.
- Hungary: 45/2014. (II. 26.) Korm. rendelet 22. § (1) c) and (1a)–(1c) (as amended by 415/2025. (XII. 23.) Korm. rendelet).

How the module meets each requirement:

| Requirement | Implementation |
|---|---|
| Function labelled "elállás a szerződéstől" (HU, exact wording required by the decree); EN/DE/SL use the directive's official wording: "withdraw from contract here", "Vertrag widerrufen", "kliknite tukaj za odstop od pogodbe" | Menu item, footer link, button on the service page, page title |
| Continuously available, prominent, easy to access during the period | Footer link on every page; menu item under Support; box with a button on the service page while that service is within the period; the guest form is always available |
| Statement: name, contract identification, e-mail for the acknowledgement (provide **or confirm**) | Logged in: name and e-mail filled in (editable), items listed with checkboxes, "whole order" option. Guest: name, e-mail, order number, proforma/invoice number, domain, free text |
| Confirmation function labelled "elállás megerősítése" / "confirm withdrawal" / "Widerruf bestätigen" / "potrdi odstop od pogodbe" | The only submit button of the form |
| Acknowledgement on a durable medium, without undue delay, with the content and the date and time of submission | E-mail "Withdrawal Receipt" sent immediately: full text, items, contact, reference, date and time (server time zone), refund sentence |
| Statement sent before the deadline counts as in time | The submission time is stored (UTC) and never changes, also when confirmation comes later; the admin page shows "in time / late" per order |
| Recital 37: no re-identification when logged in; partial withdrawal; links to the function | Logged-in owner needs no further check; items can be chosen one by one; `index.php?m=withdrawal&item=service:123` preselects an item |
| No reason, no retention offer, no pop-up (dark patterns) | No reason field, no extra step, no modal: one form, one button |

## How it works

### Logged-in account holder (main path)

`index.php?m=withdrawal` lists the orders with items still within the withdrawal period (see below). The client ticks items or the whole order (or describes another contract in an optional field) and presses **Elállás megerősítése**.

- E-mail = the account's address: no further check (`verification: not needed`). The receipt goes out with the SendEmail API, so it is in the client's e-mail history.
- Another e-mail address: the receipt goes to that address (also saved to the client's e-mail history), and a **confirmation request** goes to the account's registered address.

"Whole order" means all the items of the order listed on the page (the statement says so); excluded products and domains are not part of it. If a ticked item's deadline passes while the page is open, the form is shown again with a note to check the list, rather than silently leaving the item out.

Only the account owner (or staff using "Login as Owner") sees the list. Other users of the account get the guest form, prefilled with their name and e-mail.

### Guest form (fallback)

Anyone can send a statement without logging in. It is **always accepted and acknowledged**, also when no order is found. The module then looks for the account (order number as customers see it, proforma/invoice number, domain, e-mail):

- **At least two of these point to the same single account** (e.g. e-mail and order number): a confirmation request goes to that account's registered address.
- **Only one detail matches** (e.g. just a domain, which is public, or just an e-mail address): no automatic mail, since a stranger could know that one detail and would otherwise be able to make the company send a "please confirm" mail to any customer. The addon page shows the possible client; staff check it and send the link with one click, or verify by hand.
- **Nothing, or several accounts:** "No account found"; staff identify it by hand.

The page and the receipt look the same in every case, and the confirmation request and the ticket are sent after the response has been delivered (`fastcgi_finish_request` / `litespeed_finish_request`), so neither the page nor its response time tells whether an order, domain or e-mail exists.

If the browser sends the form **without a captcha answer** (the captcha script was blocked or did not load), the statement is still accepted and stored with its time, but its receipt is **held**: the page says the acknowledgement follows after a short check, and staff send it from the addon page if the statement is genuine. Mailing it automatically would let a bot send the company's mail to any address. At most 10 such statements per hour are accepted from all addresses together.

### Confirmation request

A one-time link (`index.php?m=withdrawal&action=verify&code=…`, 256-bit random, only its SHA-256 is stored), valid for 7 days by default. It is sent only to the account's registered address (not to its contacts). Opening the link moves the code into the session and reloads the page without it, so the code never reaches analytics or chat scripts or a referrer. The page shows what is withdrawn from (items, order/invoice number, domain; **not** the free text the sender wrote, which could be anyone's words), says plainly that confirming means the contracts end and the money is refunded, and has one button; only the button (POST with CSRF token) confirms, so mail scanners that open links do not confirm anything. **Staff may not process a statement until it is confirmed** (or marked as verified by hand on the addon page); the statement still counts from its original submission time. Unused links are marked expired by the daily cron; staff can send a new link from the addon page.

### The withdrawal period

14 days from the conclusion of the contract. The module assumes terms of service under which the contract is concluded when the order is accepted, signalled by starting the service. WHMCS's own *Accept Order* step is **not** that moment: staff often accept orders in batches, weeks after the services started. So the period runs **per item, from when it was started**, and ends at the end of the 14th day after that day.

**Time zone:** times shown to customers and staff, and the midnight that ends the period, are in the server's time zone: PHP's `date.timezone` (php.ini), which WHMCS also uses for its own dates. Set it to your business's zone (e.g. `Europe/Budapest`); customer texts show the time without a zone name, the admin page and ticket notes name the zone. Changing it later moves the deadlines of items not withdrawn yet, but not the stored times of statements (kept in UTC).

The start is the first matching activity log entry WHMCS itself writes after the order:

| Item | Start |
|---|---|
| Service with a module | `Module Create Successful - Service ID: N` (typically seconds after payment) |
| Service without a module, product addon | `Order Accepted - Order ID: N` (accepting the order is what activates these) |
| No log entry | payment of the order's invoice, failing that the order date |

- The start found is stored in `mod_withdrawal_item_starts` (with its source), so the log is searched only once per item.
- Items not started yet (Pending) are listed as open ("not started yet") for 60 days after ordering.
- Listed: services and product addons of orders placed in the last 120 days that are not Cancelled/Terminated/Fraud. Each item shows its own deadline.
- **Not listed:** domains (the right of withdrawal does not apply to them), and the products and addons in the *Products without a right of withdrawal* setting (empty by default; list for example SSL certificates or software licences). A customer can still send a statement about them through the "Other contract" field or the guest form; staff decide.

Not listed (the client can still describe them in the "Other contract" field or use the guest form): renewals, upgrades, and items added by staff without an order.

### Checkout: products without a right of withdrawal

If the cart holds a product or addon from the *Products without a right of withdrawal* setting, the checkout page shows a warning naming them (in the customer's language) and a checkbox: the customer expressly requests immediate performance and acknowledges that the right of withdrawal does not apply to them. The order cannot be placed until it is ticked (`required` in the browser, and checked again on the server with `ShoppingCartValidateCheckout`). The acknowledgement goes into the activity log with the order and the client: `Withdrawal: order N placed with the acknowledgement that the right of withdrawal does not apply to: …`.

The checkbox is part of the hook output of the checkout page, so it depends on the cart template (order form):

- The template must show the hook output (`{foreach $hookOutput as $output}`) **inside the checkout form**, between `<form … id="frmCheckout">` and `</form>` in `templates/orderforms/<template>/checkout.tpl`. WHMCS's `standard_cart` does this; check it in any other or customised cart template (also after a WHMCS update that replaces the template).
- If the hook output is missing, the checkbox never appears but the server still requires it: **every order with such a product is refused.** If it is shown outside the form, ticking it has no effect and the result is the same.
- The items are read from the cart session (`$_SESSION['cart']`), which WHMCS does not document (see [Compatibility](#compatibility)).

**Domain registrations** get a checkbox of their own on the checkout page: registration is performed in full in real time, so the customer must tick that they request immediate performance and lose the right of withdrawal once the domain is registered. The order cannot be placed until it is ticked (in the browser and on the server, as above, so the same template requirement applies: without the hook output inside the form, **every order with a domain registration is refused**). The activity log gets `Withdrawal: order N placed with the request for immediate registration and the acknowledgement that the right of withdrawal is lost once registered: example.com`. Transfers and renewals get no checkbox.

On the checkout page the withdrawal notice (where and how to withdraw, without a checkbox) and both acknowledgements are shown in one card with a heading, like the terms of service box of `standard_cart` (`card panel-danger`): the notice first, then each acknowledgement with its own checkbox, separated by lines. With only the notice, the card has no checkbox. The card carries the `withdrawal-ack` class, so a customised cart template can show it apart from the rest of the hook output (for example under the terms of service), as long as it stays inside the form.

The withdrawal notice (checkout page, order complete page, `{$withdrawal_notice}` in the Order Confirmation e-mail) is left out when the cart or order holds only products and addons from this setting and domains, as there is nothing to withdraw from. If the order cannot be determined, the notice is shown.

### Ticket

Every statement opens a ticket (priority High) in the department chosen in the settings, without a ticket e-mail (the module sends its own receipt):

- Logged-in client: on the client's account, linked to the first withdrawn service. The message is the statement itself (the client sees it in their tickets).
- Guest: a guest ticket with the name and e-mail given.
- An internal **ticket note** (English) holds everything for staff: submission time, verification state, receipt state, refund deadline, items with their start and deadline, what the guest typed, IP, browser, link to the addon page. Later events (confirmation, manual verification, status changes, expiry) add further notes.

### Admin page (Addons › Withdrawal from Contract)

- List with filters (processing status, verification, source, date range, search) and paging.
- Details: the statement as submitted, items with start, deadline and in-time check, the consumer's identification data, IP and browser, integrity check, event log.
- Actions: processing status (New / In progress / Completed / Rejected) and notes; *In progress* and *Completed* are refused until the statement is verified; *Rejected* needs a note. Send a new confirmation link (to a given client id), mark as verified by hand (with the reason, optionally setting the client), resend the receipt, open the ticket if it failed.
- Setup checks: no department selected, missing e-mail templates (install button), Order Confirmation e-mail without the notice (insert button), WHMCS mailer not available.

Refunds must be made within 14 days of the submission, to the original payment method: the admin page and the ticket note show the date.

## Installation

1. Put the module into `modules/addons/withdrawal` of your WHMCS installation (the folder name must be `withdrawal`), e.g. download [`whmcs-withdrawal-addon.zip`](https://github.com/CSB-IT/whmcs-withdrawal-addon/releases/latest/download/whmcs-withdrawal-addon.zip) from the latest [release](https://github.com/CSB-IT/whmcs-withdrawal-addon/releases) and unpack it in `modules/addons/`, or `git clone https://github.com/CSB-IT/whmcs-withdrawal-addon.git modules/addons/withdrawal`.
2. Create the ticket department for statements if it does not exist (Setup › Support › Support Departments), e.g. **Billing**.
3. Setup › Addon Modules › **Withdrawal from Contract** › Activate. This creates the tables and the e-mail templates (see below). Then *Configure*: select the ticket department, check the other settings, and give access to the admin roles that handle refunds.
4. Open Addons › Withdrawal from Contract and clear every warning at the top:
   - *Add `{$withdrawal_notice}` before the signature*: puts the notice (where and how to withdraw, with the link) into the **Order Confirmation** e-mail in every language. The text comes from the module's language files, in the client's language.
5. Put the address `https://<your-whmcs>/index.php?m=withdrawal` into your terms of service.
6. Test it (see [Testing](#testing)).

Deactivating the module keeps all data, but the withdrawal function disappears from the portal: do not leave it deactivated.

### Settings

| Setting | Default | |
|---|---|---|
| Ticket department | none | Every statement opens a ticket here. |
| API admin user | empty | Admin username for the localAPI calls (OpenTicket, AddTicketNote, SendEmail). Empty: the WHMCS default. |
| Confirmation link valid for | 7 | days |
| Guest statements per IP | 5 | per hour; 0 = no limit |
| Products without a right of withdrawal | (empty) | product ids, comma separated (`a12` = product addon 12); not listed on the withdrawal page, and at checkout the customer must acknowledge that the right of withdrawal does not apply to them. Domains are never listed. New products without a right of withdrawal must be added by hand. |

## E-mail templates

Two WHMCS **General** templates, created on activation in Hungarian (master), English, German and Slovenian, from the files in `email-templates/` (`<name> - HU|EN|DE|SL.html`, first line `<!-- Subject: … -->`). Existing templates are never overwritten, so they can be edited in Setup › Email Templates; the addon page reinstalls only missing languages.

| Template | Sent to | When |
|---|---|---|
| Withdrawal Receipt | the address in the statement | right after submission; again from the addon page |
| Withdrawal Confirmation Request | the registered address of the client account | guest statement with an identified account, or a logged-in client giving another address; again from the addon page |

Merge fields: `{$withdrawal_reference}`, `{$withdrawal_name}`, `{$withdrawal_email}`, `{$withdrawal_submitted}` (date and time, server time zone), `{$withdrawal_items}` (HTML list), `{$withdrawal_identification}` (HTML list), `{$withdrawal_statement}` (full text, HTML; the receipt uses only this, as it contains everything), `{$withdrawal_url}`. The confirmation request also has `{$withdrawal_verify_url}`, `{$withdrawal_verify_expires}` and `{$withdrawal_has_details}`; in it `{$withdrawal_identification}` leaves out the sender's free text and `{$withdrawal_statement}` is empty, so a stranger's words never reach the account holder in the company's name. All values are HTML-escaped.

The Order Confirmation e-mail gets `{$withdrawal_notice}` (HTML sentence with the link) and `{$withdrawal_url}` from the `EmailPreSend` hook.

How the mails are sent:

- Receipt to a client account's own address: the **SendEmail** API (logged in the client's e-mail history).
- Confirmation request: through the WHMCS mailer (below) to the account's registered address only, saved to the client's e-mail history. SendEmail would also copy it to the account's contacts that receive general e-mails, and the one-time link is for the account holder. If the mailer is not available, it falls back to SendEmail.
- Receipt to any other address (guest, or another address given by a logged-in client): WHMCS has no documented API for this, so the module uses the WHMCS mailer itself: `WHMCS\Mail\Template` and `WHMCS\Mail\Message` (documented classes) and `WHMCS\Module\Mail::factory()->send()` (not documented; commercial modules use the same call). The template is rendered with Smarty with the merge fields as variables only, so user input is never parsed as template code. For a logged-in client the mail is also saved to their e-mail history.
- If that call stops working after a WHMCS update, the receipt is marked **not sent**: the customer's confirmation page says so, and the addon page, the ticket note and the activity log tell staff to send it by hand. The addon page also warns when the mailer class is missing.

## Storage

Tables (created with Capsule on activation, never dropped):

- `mod_withdrawal_declarations`: one row per statement. **Content columns** (never updated): reference (`EL-` + 8 random characters), source, client id, user id, admin id (staff logged in as the client), name, e-mail, language, items (JSON: orders with the whole-order flag and the items, each with its start time, its source and its deadline), identification (JSON), the full statement text, submission time (UTC), IP, browser (user agent), and a SHA-256 hash of all of these. **State columns**: matched client, matching details, verification state, address, token hash, expiry and time, ticket, receipt state, processing status, admin notes. The code only ever updates state columns (each change in one transaction with its event, and only if the statement has not changed since it was read), and the admin page shows an alert if the hash no longer matches the content. The hash is not keyed: it reveals a row changed in the database by mistake or by a careless edit, but whoever can write the table can also recompute it. Against a deliberate change the receipt e-mail the consumer holds is the evidence.
- `mod_withdrawal_events`: what happened to each statement, when and by whom (receipt, confirmation, status changes, notes).
- `mod_withdrawal_item_starts`: when each item was started (see [The withdrawal period](#the-withdrawal-period)).
- `mod_withdrawal_attempts`: rate limit (hashed IP, action, time), entries older than 48 hours are deleted daily.

Every statement, confirmation and status change is also written to the WHMCS activity log (`logActivity`).

**Retention:** statements and their events are kept indefinitely; the module deletes nothing. If a retention period is set later (e.g. 5 years, the general limitation period in Hungary), add a cleanup step to the `DailyCronJob` hook.

## Security

- **Nothing automatic:** no cancellation, suspension, deletion or refund.
- **CSRF:** own session token on every form (client and admin), plus the WHMCS `{$token}` / admin token where WHMCS checks it.
- **Captcha** on the guest form, using the WHMCS captcha setting (General Settings › Security): the module reads the provider and keys with `WHMCS\Config\Setting` and verifies the token with Google/hCaptcha itself, as WHMCS documents no way to validate its captcha from an addon. Supported: reCAPTCHA v2 (checkbox, invisible), v3, hCaptcha. With the built-in image captcha or captcha turned off, only the honeypot and the rate limit protect the form. If the provider cannot be reached, the statement is accepted and the event log says the captcha was not checked (a withdrawal must not be lost because Google is down).
- **Rate limits per IP and hour:** 5 guest statements (setting), 10 logged-in statements, 30 failed captchas or honeypot hits, 30 confirmation attempts; 10 guest statements without a captcha answer per hour from all addresses together. The IP is the one WHMCS determines (`CurrentRequest::getIP()`, which honours the trusted proxies set in WHMCS), falling back to `REMOTE_ADDR`. A broken limiter never blocks a statement.
- **Honeypot:** a hidden field (`display:none`, a name autofill does not know); hits are logged so that a browser filling it would be noticed.
- **Input:** WHMCS HTML-encodes every request variable and stores names that way; the module decodes text once where it comes in and escapes it once on output, so `O'Brien` and `Kovács & Fia` appear as typed. Invalid UTF-8, control and 4-byte characters are cleaned before storing (also from the browser string).
- **Ticket notes:** everything the consumer typed goes into the Markdown note as inline code, so it cannot add links, images or fake formatting.
- **Admin page:** a successful action redirects back (POST/redirect/GET), so reloading never repeats it.
- **No data probing:** the guest form answers the same way whatever was typed; matching results are visible to staff only.
- **Confirmation links:** 256-bit random, stored hashed, single-use (a conditional update: two parallel clicks or the daily expiry cannot both apply), expiring, confirmed by POST only, removed from the address bar on arrival.
- **Output escaping** everywhere (Smarty `escape`, `htmlspecialchars`); user input never becomes template source.
- `.htaccess` denies web access to the module folder (Apache/LiteSpeed; on nginx deny `/modules/addons/withdrawal/`).

## Compatibility

Written for WHMCS 8.13 on PHP 8.1+ (enums, readonly properties), using documented APIs where they exist (addon module API, Capsule, localAPI `OpenTicket`, `AddTicketNote`, `SendEmail`, hooks, `WHMCS\Authentication\CurrentUser`, `WHMCS\Config\Setting`, `WHMCS\Module\Addon\Setting`, `WHMCS\Product\Product::getProductName`, `WHMCS\Mail\Message`, `WHMCS\Mail\Template`). Undocumented dependencies, each with a fallback:

| Dependency | Used for | If it breaks |
|---|---|---|
| `WHMCS\Module\Mail::factory()` | receipts to non-account addresses; confirmation requests | receipt marked not sent, staff warned (see above); confirmation request through SendEmail |
| `WHMCS\Utility\Environment\CurrentRequest::getIP()` | visitor IP for the rate limits | `REMOTE_ADDR` |
| `fastcgi_finish_request()` / `litespeed_finish_request()` (PHP SAPI) | sending the confirmation request and the ticket after the response | they run before the response (slower answer for matched guests) |
| `tblactivitylog` entries written by WHMCS (`Module Create Successful`, `Order Accepted`) | start of each item, i.e. the withdrawal period | payment date, then order date (shorter period: staff should be lenient) |
| `App::get_admin_folder_name()` / `$customadminpath` | admin link in the ticket note | link points to `admin/` |
| `generate_token()` | WHMCS admin CSRF token on admin forms | the module's own token still protects them |
| `Smarty` class (Smarty 3/4) | rendering direct mails | simple built-in renderer |
| Captcha setting names in `tblconfiguration` | guest captcha | no captcha (honeypot + rate limit) |
| Addon template in `templates/clientarea.tpl` | client page | as WHMCS's official sample addon |
| Cart session `$_SESSION['cart']` (`products[].pid`, `products[].addons`, `addons[].id`, `domains[].type`) | products without a right of withdrawal and domain registrations in the cart | no checkboxes at checkout; orders go through without the acknowledgements |
| `{$hookOutput}` inside the checkout form of the cart template (as in `standard_cart`) | the acknowledgement checkboxes at checkout | orders with products without a right of withdrawal or with a domain registration cannot be placed |

WHMCS 9 moves to Smarty 4 and PHP 8.2+; the templates use no removed Smarty features.

## Testing

On a staging copy, or on the live system with a test client account:

1. As a guest: footer link → form → send with a made-up order number. Check: confirmation page, receipt e-mail (content, time in the server's time zone), guest ticket in the department with the internal note, addon page "No account found".
2. As a guest with the test account's e-mail address **and** a real order number of it: receipt to the given address, confirmation request to the account's address (the link opens a page without the code in the address bar), confirm; check the ticket note and the addon page ("Verified").
3. As a guest with only the order number: no confirmation request; the addon page names the possible client; send the link from there.
4. As a guest with the captcha blocked in the browser (e.g. an ad blocker on google.com): the page says the acknowledgement follows; the addon page shows the receipt as held; send it from there.
5. Logged in as the test client with a fresh, paid order (the service starts on payment): menu item under Support, button on the service page (none on domain pages), the item preselected from the button, withdraw from one item, then the whole order. Receipt in the client's e-mail history (Clients › Emails).
6. Logged in, with another e-mail address: receipt to that address (also in the e-mail history), confirmation request to the account address.
7. Admin page: try *In progress* on an unverified statement (refused), mark it as verified by hand, set *Completed*, check the event log and the ticket notes. Then cancel the test services and delete the test ticket by hand; the statements stay (test rows can be deleted directly in the database if needed).
8. Checkout and order complete pages show the notice; the Order Confirmation e-mail contains it. A domain registration in the cart adds the domain checkbox at checkout; the order cannot be placed without ticking it, and after ticking the activity log has the acknowledgement with the domain name. With only a domain, or only products from *Products without a right of withdrawal*, in the order, none of the three shows it.
9. Put a product from *Products without a right of withdrawal* in the cart: the checkout page names it with a checkbox; the order cannot be placed without ticking it; after ticking, the activity log has the acknowledgement with the order number.

## Limitations

- The list covers new orders (services and addons; domains and the excluded products are left out on purpose). Renewals, upgrades and staff-created items are handled through the free-text field or the guest form.
- The start of an item comes from the activity log; if WHMCS's wording of these lines changes in an update, or an entry is missing, the payment or order date is used, which can give a shorter period. Staff should then accept statements that arrive a little later, and the log prefixes in `lib/Eligibility.php` (`LOG_PREFIXES`) should be updated.
- The page template is the module's own (`templates/clientarea.tpl`, Bootstrap 4, for themes based on twenty-one).
- The checkout acknowledgement needs a cart template that shows the hook output inside the checkout form (see [Checkout](#checkout-products-without-a-right-of-withdrawal)); check custom cart templates before listing products in *Products without a right of withdrawal*.
- The admin area is English only.

## Releases

Pushing a version tag (`v1.0`, `v1.1.0`, …) runs the GitHub workflow in `.github/workflows/release.yml`: it checks every PHP file with `php -l`, builds `whmcs-withdrawal-addon.zip` (no version in the name, so `releases/latest/download/whmcs-withdrawal-addon.zip` always gives the newest; one `withdrawal/` folder, ready to unpack in `modules/addons/`; files marked `export-ignore` in `.gitattributes` are left out) and publishes it as a GitHub release with generated notes. Keep `version` in `withdrawal.php` in step with the tag.

## License

Copyright (C) 2026 CSB IT

This program is free software: you can redistribute it and/or modify it under the terms of the GNU General Public License as published by the Free Software Foundation, either version 3 of the License, or (at your option) any later version. It is distributed in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See [LICENSE](LICENSE) for the full text.
