=== ASDE Scouts de España - Gestor CRM para Grupos Scouts ===
Tags: scouts, crm, members, treasury, private area
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 8.0
Stable tag: 0.67.4
License: MIT
License URI: https://opensource.org/licenses/MIT

Private area and management for Scout Groups (members, users, reports, treasury and uniforms) with data read from SinergiaCRM.

== Description ==

Gives each Scout Group a WordPress **private area** with data read from **SinergiaCRM** (the federal CRM of ASDE Scouts de España). Each group has its own CRM access and **one group never sees another**.

* **Members login** with a username (member number or email), password and two-step verification (with Wordfence), plus access requests that check the person's data.
* **Member records** (read, and edit when the CRM allows it), with changes proposed by families that need approval.
* **Users and member numbers**, reports with CSV download and per-section scope.
* **Treasury:** families, fees, installments, federation costs, bank import (Norma 43 or CSV) and SEPA direct debit (`pain.008` file).
* **Uniforms:** orders, payment, delivery and a summary for the supplier. "My payments" for families.
* Texts in **Spanish, Catalan, Basque and Galician**, with labels that can be changed without touching code, and group colors.
* It does not depend on any theme (Enfold is suggested).

The **mobile app** (installing the private area on Android and iPhone, push notifications) is a separate plugin: "ASDE Scouts de España - App móvil del Gestor CRM".

= Privacy =

* Personal data (names, phone numbers, health) **is read from the CRM at the time and is not stored in WordPress**; health data is never stored.
* WordPress stores, **encrypted** and for a short time: each account's email, access requests (30 days) and SEPA direct debit authorizations (while valid and for 14 months after).
* Every action is recorded in an audit log with field names, never values.

== External services ==

This plugin connects to **SinergiaCRM**, the CRM where the members' data lives (SinergiaCRM is developed by SinergiaTIC). Without it the private area has no data.

* **Which server:** only the SinergiaCRM instance of the federated organization. The administrator enters its address and the API user of each group in *Grupos Scouts → Grupos y conexión CRM*. Nothing is sent to any other service.
* **What is sent:** the group's API user and password (to open a session) and the queries each screen needs (for example a member number, a document number to check for duplicates or a search text). When a person with permission edits a record, approves a change, registers or removes a member or signs a SEPA authorization, the new values are sent to the CRM.
* **When:** when someone uses the private area or the plugin's screens in wp-admin, and in background tasks started from them (member numbering, refreshing the encrypted copy of the records).
* **Terms and privacy:** the use of the CRM is governed by the agreement between the federated organization and SinergiaTIC (https://www.sinergiatic.org/). SinergiaTIC's privacy policy: https://www.sinergiatic.org/es/politica-de-privacidad/

== Installation ==

1. Upload the plugin in *Plugins → Add New → Upload Plugin* and activate it.
2. Go to *Grupos Scouts → Instalación y entorno* (Installation and environment) and press the button that creates the pages, roles and tables.
3. Choose the federated organization in *Grupos Scouts → Organización federada* and add the group, with its CRM user, in *Grupos Scouts → Grupos y conexión CRM*.

Requirements: WordPress 6.4 or later, PHP 8.0 or later with the sodium extension, and HTTPS recommended.

== Frequently Asked Questions ==

= Does it store members' data in WordPress? =

No. Data is read from the CRM on each request (with a short, encrypted copy of the records to make it faster). What it does store is described under "Privacy".

= Does it write to the CRM? =

Only when a person with permission asks for it (editing a record, fixing a member number, approving a change or a request); everything is logged.

= Where is the mobile app? =

In the separate plugin "ASDE Scouts de España - App móvil del Gestor CRM".

== Changelog ==

= 0.67.4 =
* No template uses <noscript> any more (the server cut the page from that tag): the event "Publish" and "Resend notice" dialogs are no longer duplicated inside a <noscript> (without JavaScript the CSS shows them open), and the "New ingredient" hint of the recipe editor is a plain element shown only without JavaScript. A new test fails if a <noscript> comes back.

= 0.67.3 =
* Bank: the "Import" button of the file preview works again on the production server. The page-size form of the pagination ended in a <noscript> that the server cut, leaving that form open; the browser then ignored the Import and Cancel forms that follow it. The pagination, the group selector and the report selector now use a plain button shown only without JavaScript (as the Treasury sub-menu already did).

= 0.67.2 =
* Bank: the "Import" and "Cancel" buttons of the file preview now post to the plain Bank address (without the preview's query string), as the file upload does, because on some servers a POST to an address with a query string came back as the same preview without importing.

= 0.67.1 =
* Bank: an income whose family has nothing left to pay in the event is now marked as reviewed and linked to that event and family, without recording a second payment (before, it failed with "That family has nothing pending in this event").
* Bank: the "Import" and "Cancel" buttons of the file preview now send their action in a hidden field of their own form, so the import no longer just reloads the preview on servers where the button's own name did not arrive.

= 0.67.0 =
* Office mode (regional federation): the groups are now the Scout Groups the office's CRM credential can see. They are added or removed automatically when the connection is tested and by the daily task, read with the office credential and always filtered by their own CRM security group. Groups registered by hand keep their own credential.
* Office mode: the invitation to register a group (admin menu and public form) is hidden once the office credential is saved; group registrations are shown only while some are pending.

= 0.66.5 =
* Treasury: the page content no longer disappears below the round selector on some servers: the "View" button of the self-submitting selectors is a plain button hidden by CSS when JavaScript runs, instead of a noscript element.

= 0.66.4 =
* Event sign-ups: fixed the layout of the "Print list" window (title, options and buttons were side by side).

= 0.66.3 =
* Event sign-ups: "Print list" opens a window to choose between printing the list or downloading it as an Excel file; the buttons above the list are aligned.

= 0.66.2 =
* Event sign-ups: the "Filter..." panel no longer has a general search box; Status and Payment are drop-down lists (Payment: yes / no).
* Fix: the direct-install package shipped an outdated Spanish language file, so some new texts (Filter, Print list, Notify those who have not paid...) appeared in English.

= 0.66.1 =
* Event sign-ups: search the participants, sort by column headers and print the list of participants.
* Event sign-ups: new "Notify those who have not paid" button. It emails everyone with a payment pending (amount, reference and the group's bank account) and sends Treasury and the event director the same list with the contact details of the participants and their tutors.
* Group details: new fields for the group's IBAN and account holder; they are used in the payment emails and as a fallback for the shop's IBAN.
* Reimbursements: new "Requested by" column and an "account is not mine" option with the account holder's name.
* All grids can be sorted by every column and have a collapsible "Filter..." panel with a field per column.

= 0.66.0 =
* Event menu: the shopping list has a "Print shopping list" button that prints only that list (event, day, every ingredient with its quantity, no costs). The page "Print" button now also prints all the ingredients, not only the first page.
* Shop: new option to order from the supplier without waiting for payment (customers pay on delivery); the order list can be sorted by clicking each column title.
* Inventory: sort by columns, quantity filter and export to Excel; tick all the equipment and act on the ticked items (write off, sell / stop selling in the shop); an item opens in a pop-up window with arrows to the previous and next one; "Reserved units" per item; the uniform shirt size is picked from a list with stock.
* Bank: the family search of "Mark as reviewed" also finds by member number.
* Faster pages: event team accounts, upcoming SEPA debits and the event list are read once per request.
* My section: it appears under "My space" with a section selector; Secretary's office and Coordination see it when they have a section assigned.
* Tests no longer depend on events that already exist in the group. New docs: Google sign-in plan and full-administrator profile (plans only, no code).

= 0.64.25 =
* The Coordination role is now the superuser of the private area: it has the permissions of every other role (except the read-only and multi-group ones of the Office) and still cannot enter the WordPress back office.
* Security: XML-RPC is turned off by default (filter `asde_ap_desactivar_xmlrpc` to keep it, e.g. for Jetpack or the WordPress app), security headers on the private area pages, and SSL certificates are verified in the site's own requests when the environment is `production`.
* Email log: the preview of a sent invitation shows the group's customized text when there is one.
* Group details: new "Email customization" tab. The Coordination team can choose a message (invitation, welcome after an approved request, password recovery, rejected request) and rewrite its subject and text in a simple visual editor (bold, italic, underline, lists, links and data fields such as the group name). The text is cleaned when saved and the message can go back to the original text. The email keeps the group's header and colours.

= 0.64.23 =
* My section: it now appears under "My space" for scouters, and Coordination and Secretary's office see it too when they have a section assigned. With more than one section, a selector at the top switches between them.
* Faster pages: the event team accounts, the upcoming SEPA debits of all families and the event list are read once per request instead of once per person, family or call.

= 0.64.22 =
* Shop orders: the deposit list now has a search box, the deposit that quotes the order number comes preselected and in bold (the date and amount are filled in), and the payment methods offered are only the ones active in the shop settings.

= 0.64.21 =
* Shop orders: when validating a payment as "Deposit into account", the unreconciled bank deposits are listed (the same as in the bank screen). Choosing one pays the order with its date and amount and reconciles the deposit.

= 0.64.20 =
* Bank: the list fits its card on narrower screens (shorter payer and family field). Help texts updated for the new Action menu.

= 0.64.19 =
* Bank: the actions of a pending transaction are now one "Action" drop-down menu (Reconcile, Shop payment, Other, Link) with a help tooltip on each option, in its own column. The family and the round stay on one line, rows are vertically centred and the description shows only the payer (the rest is a tooltip).

= 0.64.18 =
* Treasury: the unpaid shop orders are listed in the payment control, and each one can be paid by choosing the bank deposit that covers it (a pop-up with the matching deposits first). Together with the shop and the bank, a shop order can now be paid from all three places. No database changes.

= 0.64.17 =
* Bank: guided assignment. When a bank transaction carries a family code (F6840001), an order code (U6840007) or an event code (E6840012), a pop-up lists them after importing a file (and from a button in the bank list) with the proposed assignment: fee payment, order paid, or event payment. Nothing is assigned until Treasury confirms; the reliable ones come ticked, two codes or a different amount come unticked with a warning. No database changes.

= 0.64.16 =
* Bank: an income reviewed with an event and a family is now recorded as a payment of the family's sign-ups in that event (it shows in the event's payments and counts in its balance). Changing the event or family, or undoing the review, cancels that payment. No database changes.

= 0.64.15 =
* Fix: choosing an option in a predictive drop-down (for example the event when reviewing a bank transaction) no longer closes the pop-up window.
* Reviewing bank transactions: the event list now offers only published events (plus the one already linked).

= 0.64.14 =
* Built-in help: the events agenda, paying a shop order from a bank deposit and undoing a delivery now have their screens described. Text only; no code changes.

= 0.64.13 =
* Shop / bank: associating a deposit with an order by hand can no longer pay the same order twice at once, asks the server for confirmation when the amount differs from the order's and refuses orders with nothing to pay.

= 0.64.12 =
* Translations: fixed six plural texts that showed the singular form ("Queda 3" instead of "Quedan 3", "1 corregida" with several…).

= 0.64.11 =
* Translations: every text of the private area is now translated into Spanish, Catalan, Valencian, Galician and Basque (the event wizard and the administration screens showed some English). Two labels written only in Spanish now go through the translation system.
* Search lists: every drop-down that lists data (people, families, events, groups, provinces, equipment, ingredients, recipes, budget items…) or has more than 10 options is now predictive: type a few letters and pick from the matches. Short fixed lists stay as they were.

= 0.64.10 =
* Sign-in: fixed choosing an account when the member numbers are numeric ("Choose one of the accounts in the list" appeared even after picking one). Someone with a scouter account and a family account can now sign in with either.

= 0.64.9 =
* Events: published events now show how many people have enrolled, in the agenda (new "Enrolled" column) and on the event page. It counts pending and confirmed enrolments, whether the authorisation was signed on the web or handed in on paper; the waiting list and withdrawals are not counted.

= 0.64.8 =
* Shop and bank: in Treasury → Bank, a pending income can now be linked by hand to an unpaid shop order ("Pay a shop order…"): the order is marked as paid with the date and amount of the income, and undoing the payment returns the income to pending. Until now this only worked when the bank description carried the order number.
* Shop: "Mark as delivered" now asks for confirmation (in the list and in the order), and the list offers "Undo" on delivered orders to roll back a delivery marked by mistake.

= 0.64.7 =
* Events: the places for the Scouters and Support volunteers sections are now the people of the team with that function (Support = support volunteers; director, monitor, in training and scouter without qualification = scouters). They change when people are added to or removed from the Team tab; while the team is empty, the places typed by hand are kept.
* Events: in a draft, the event form no longer locks the sections, expected participants and cost after Treasury approves the budget (a change withdraws the approval); it locks only once the event is published.

= 0.64.6 =
* Events, team: a new function "Scouter without qualification" in the Team tab. The person is on the team (can manage the event, does not pay) but does not count towards the monitor ratio.

= 0.64.5 =
* Events: a person who has both a scouter account and a family account under the same email now sees their children in "My events" when signing in with the scouter account, and can sign them up (and sign the authorisation) from there. Only event sign-ups are affected.

= 0.64.4 =
* Events, budget: the Voluntariado de apoyo (support volunteers) section does not pay either, like Scouters: their cost is spread among the sections that pay.

= 0.64.3 =
* Sign-in: when the same email address belongs to several accounts (for example a scouter who is also a guardian) and the password works for all of them, the sign-in now shows a list to choose the account. The password is kept encrypted on the server for 5 minutes and the step can be used only once.
* Family accounts now also represent the other minors of their Treasury family, even if their records do not share an email. Adults in the family are never added.
* Events, budget: the Scouters section no longer pays (its cost is spread among the sections that do). Treasury sets each section's price by hand (never below the cost; anything above is the emergency fund). "Validated" becomes "approved": it no longer closes the budget, which can be changed while the event is a draft (a change withdraws the approval). The price is fixed when the event is published. Drafts approved with the old calculation go back to pending approval.

= 0.64.2 =
* Events: the team's qualification rules now depend on the size and length of the event. They are required only with 10 or more minors and 2 or more nights; otherwise they appear as suggestions. The monitor ratio is covered by qualified monitors plus people in training (no more than 50% of the qualified); monitors without a qualification do not count towards it. No database changes.

= 0.64.1 =
* Memberships: the registration and withdrawal dates are compared by day only. If the CRM sends a date with a time, a registration dated today now counts as active and a withdrawal dated today ends the membership (before, the text with a time compared as later than today). No database changes.

= 0.64.0 =
* Events: "New event" is now a six-step assistant (what, when and where, how many, money and rules, sign-up, review). It asks yes/no questions, only shows the fields that are needed, lists what you will have to do (budget, report to ASDE Baleares with its deadline, insurance, lifeguard), lets you pick the director and monitors, and can copy a previous event with the dates moved one year on. Nothing is saved until the last step. Editing an event keeps the usual form. No database changes.

= 0.63.0 =
* New module "My section" (off by default; switch it on in Scout Groups → Modules): scouters follow the personal progression of the people in their section (stage and aspects from the Scouts of Spain Educational Programme, personal goal, encrypted notes and review history). Coordination can read it. New table, capabilities and page.

= 0.62.1 =
* Treasury: the family number in Families opens a window with that family's transactions (read-only). "Recent withdrawals" can be marked as seen, and then stop warning Treasury. "Mark as reviewed": the family field is now the same type-ahead selector as when reconciling (from 3 letters), also inside the pop-up window.

= 0.62.0 =
* Shop: each group chooses which payment methods it accepts (transfer, Bizum, in person, card terminal) in the shop settings; families only see those. Groups that already had the card terminal on keep it.

= 0.61.0 =
* Waiting list: new option in the form's own fields box, "Do not ask to confirm the email when signing up". When on, the person goes straight onto the list and receives an email that only informs them of the sign-up (with the link to see their data); nothing needs confirming. Sign-ups already waiting for confirmation move to the list when it is turned on. Off by default: the email is confirmed as before.

= 0.60.1 =
* Fixed language: the private area is always shown in Spanish, whatever the site language, so English and Spanish are no longer mixed when the site has no Spanish language pack. The direct-install package ships its Spanish translation file (languages/*-es_ES.mo); the WordPress.org package does not and follows the site language. The filter asde_ap_idioma_fijo can change or disable it.

= 0.60.0 =
* Translations now use the standard WordPress mechanism: all texts are written in English with the plugin text domain and are translated by the community on translate.wordpress.org (Spanish, Galician, Basque, Catalan and Valencian). The private area follows the site language; the per-person language selector and the custom label editor are removed. Emails go out in the recipient's language when that language is installed on the site.
* Events: the "event published" notice to scouters now reaches the event team (before, only volunteers of the invited sections received it). New "Resend notices / invitations" button on a published event: to the families (optionally only those not yet signed up), to the event team, or to one person.
* Email log: now the history of every email sent by any module, with filters by type, status, dates and text, and a subject column.

= 0.59.3 =
* Review fixes from the WordPress.org plugin team: translation files are no longer bundled; shortcode and template output is escaped with wp_kses; nonce is verified before any other condition in download links; more request input is sanitized.

= 0.59.2 =
* Code quality: fixes line endings in one file.

= 0.59.1 =
* Review fixes from the WordPress.org plugin team: text domain now equals the plugin slug; the per-page choice is only saved with a nonce; form nonces are sanitized before verification and permission and nonce checks are separate; all HTML output is escaped with wp_kses and an allowed-tags list instead of ignore comments.

= 0.59.0 =
* New module "Cash box and ledger" (off by default, under Treasury): the group cash box and one per section. Cash collected or paid in the other modules (fees, events, shop, refunds, advances) appears in the group cash box automatically, read live. Opening balance, manual entries, transfers between boxes and with the bank (linked to their bank movement), and cash counts with the difference recorded as an adjustment.
* Ledger: the bank and every cash box with opening and closing balance, running balance and a summary by category, by round or calendar year, with Excel downloads.

= 0.58.1 =
* Treasury: families with no member with an active membership are also hidden from the payments control screen (list, summary and totals), not only from its Excel. They stay in "Families".
* Bank Excel: the "Family" column now shows the family number and the names of its members.

= 0.58.0 =
* Treasury: the payments control Excel no longer lists families with no member with an active membership. The "All reports" shortcut is removed from the treasury bar and a new "Bank report" shortcut downloads every bank movement in Excel.
* Bank: "Download Excel" exports the movements of the current filter (date, value date, payer, concept, references, amount, status, type, family, event, note and linked movement, with totals). Two bank movements can now be linked to each other (e.g. an expense and the income that refunds it); linking does not change their status or type.
* Reports: section scouters can now select every column for the members of their sections, including the ID document.
* Ledger and cash box: plan only (doc 61), nothing changes yet.

= 0.57.1 =
* Fix: new members and leavers added from the web were sometimes not shown for several minutes. A background re-read of the CRM that had started before the change could save the old list of members over it; now every change bumps a counter and an older read is discarded.
* Fix (budgets): the federation cost is paid with the registration and insurance fees charged per child (e.g. 30 of a 140 fee), and only the rest (the yearly fee, 110) is split between the group and the section. A grant that leaves the fee below the registration and insurance no longer gives the section a negative amount.

= 0.57.0 =
* Full code review (doc 59). Money and numbering are now safe under concurrent requests: bank reconciliation, payment of shop orders with a bank income, SEPA batch payments, event places and family numbers use atomic updates or database locks. Fixes: CRM lists are never silently truncated, SEPA payments of events are always recorded, the last fee instalment closes the total, account actions never touch users of another group, and the daily task no longer stops at the first error.
* Waiting list: new "Joins as a member" button that opens the new member form filled in with the stored data (checking the ID document if there is one); when saved, the entry is marked as a member and all its encrypted data is deleted.
* Login: every user, whatever their role, needs an active membership in the CRM (family accounts: at least one of their children). If the CRM cannot be reached, access is denied with a notice.
* Access requests pending for more than 90 days are rejected automatically with the usual rejection email. Receipts are deleted when a refund or an expense is rejected, cancelled or withdrawn, if no other row uses them. "Quartermaster" added to the scouter sign-up label and the requests help.
* Email log: the preview of waiting-list emails and of group sign-up emails now shows the email that was sent, not the access invitation.
* Test suite reviewed (doc 60): new tests and every test restores the site.

= 0.56.0 =
* New "Group data" page (name, tax name, tax ID, address, postcode, town, province, contact email) in one place: everybody can see it, the Coordination team edits it (new permission, listed in Access management). The local member number is now province (2 digits, keeping the leading 0) + group number + 4-digit counter, so the "organisation code" setting is gone; numbers without the leading 0 stay valid. The SEPA creditor address now comes from the group data. No database changes.

= 0.55.0 =
* Budgets, phases 2 and 3: each section (and the group) prepares its budget with expense items (category x how many x amount each) and income items (the fundraising project target of each section and others), with balance, draft / sent / approved status (Treasury approves and reopens with a reason), copy from the previous round and real spending recorded against each item (budgeted / spent / left). New permission "Prepare the budget of their sections" (Scouters, Secretary, Coordination, Treasury; listed in Access management). Three new database tables.

= 0.54.0 =
* New "Budgets" tab in Treasury (phase 1) for Coordination, Secretary and Treasury: from the yearly fees, minus the federation cost, a configurable percentage goes to the group and the rest to the section of each member; per-section percentages and the fundraising project name of each section. Calculated live, nothing new is stored in the database. Can be switched off per group (Modules).

= 0.53.0 =
* New page "Access management" for Coordination, Secretary and Treasury: a role x permission matrix grouped by module, extra permissions for single people (with or without an expiry date, expiring on their own) and a filterable history. Every action needs the "view" permission of its module, nobody can grant permissions to themselves and sensitive permissions require a reason. Three new database tables.

= 0.52.2 =
* Waiting list: the public form requires a declaration that the data is true and that the group's conditions are accepted; the text can be edited per group. Manuals and help updated.

= 0.52.1 =
* Shop: quantity and size now sit on one line also with the Enfold theme. Office home: the cards no longer mention actions the office cannot do.

= 0.52.0 =
* Bank: when marking a movement as reviewed it can be tied to an event and to a family (shown in the bank list, the family history and the event accounts). Adds a column to the bank table.
* Events: publishing asks in a window whom to notify by email (families, scouters or everyone); if nothing is ticked, no email is sent.

= 0.51.0 =
* Shop: products now take their stock from the general inventory. A row of the inventory marked "Se vende en la tienda" is a shop variant; selling it more than is in stock is allowed and the shortfall goes to the supplier order. Existing shop stock is moved to the inventory once. Adds two columns to the inventory table and one to shop variants.

= 0.50.0 =
* Office web: new "Oficina" manual and help, read-only screens without action buttons, and every record viewed or file downloaded by the office is audited.
* Office web: groups can sign up by invitation (one-use link valid 14 days, credential checked on the same screen and stored encrypted); two new tables.
* Office web: the federal office can store its CRM credential (encrypted, with a connection test) and there is a new read-only "Oficina" role that can pick any group and sign in without a member record. Nothing changes for group sites.
* New setting "Installation type" (Organisation settings): the plugin can be installed on a group's WordPress (default, nothing changes) or on the federal office's WordPress. It does not change any screen yet: it is the first step towards the office read-only view and the group invitation flow. It can be fixed with the ASDE_AP_MODO constant in wp-config.php.

= 0.49.0 =
* Shop: each group can add a link to its public shop in the website's main menu (text set in the shop settings; no text, no link). Manuals and help updated for the new shop flow.

= 0.48.1 =
* Screens: filters and action rows (search, status, dates, "mark as paid", adjustments, contact log, material reservation, new refund…) now go on a single line where they fit, with the fewest fields possible (drop-downs instead of radio buttons); on narrow screens they wrap without overflowing.

= 0.48.0 =
* Shop: new "Pedido de camisas" tab (orders to the supplier). Coordination groups what customers have already paid and the shop does not have in stock, creates the order to the supplier (downloadable as Excel) and marks it as received when it arrives; anything that arrives beyond what was ordered is added to the shop stock. Customer orders that go in a supplier order cannot be delivered until it arrives. The old "next supplier order" box in the orders screen is replaced by a link to the new tab.
* Screens: filters and action rows now go on a single line where they fit (new design rule); the new tab follows it.

= 0.47.0 =
* New module "Reintegros" (off by default; turn it on in Groups > Modules): scouters and Coordination can ask to be refunded for an expense they paid, attaching a photo or PDF of the receipt (stored encrypted), optionally linking it to an event, and choosing cash or bank transfer. For a transfer the IBAN is typed by the requester, stored encrypted and deleted when the refund ends, and an email with all the details goes to Treasury. Treasury approves (or rejects with a reason); Treasury or Coordination mark it as paid, which also adds the expense to the event's accounts when it has one.

= 0.46.0 =
* Shop: new payment option "Datáfono / TPV" (card payment in person with the group's terminal). It is off by default (Shop settings); members and guests can choose it, and Treasury marks the order as paid. If the bank module is on, the bank deposit that matches what was collected with the terminal (minus the bank's fee) is suggested to Treasury, who confirms it; nothing is reconciled automatically.

= 0.45.0 =
* Shop: for products with several sizes you now type the quantity and pick the size from a drop-down (with an "Add another size" button for more rows), instead of one quantity per size. It works in the members' shop and in the public shop, and without JavaScript every row is shown.

= 0.44.0 =
* Shop: the uniform is now just another sale. The shirt and the badges are ordinary products with the shop's own stock; the special uniform form, the "first shirt free for scouters" rule, the 25 EUR shirt price, the scouter ordering for their section and serving shirts from the general Inventory are gone. Orders placed before keep showing as they were. Prices are set in each product (price and member price).
= 0.43.0 =
* New role "Intendente" (the person in charge of the group's material, matching the CRM's "Responsable de Material" position). It is granted like Secretary or Treasurer: together with the Scouter role or as a volunteer without a section. It sees every event of the group, but only the Summary and Material tabs, and manages the material (reservations, departure, return and deduction from the inventory); it sees nothing about menus, accounts, registrations or health.
* Events, menus: a reminder email about allergens still unresolved in the menu. From the date of the "Review allergies" task of the calendar until the event starts, the daily task checks the menu against the attendees and, if some dish carries an allergen of someone going and nobody has confirmed the alternative, emails the event team (not the support team, who get the kitchen sheet). Names are included only for those who can already see the whole group's health records; the others get the dish, the allergen and how many people. Nothing about health is stored: the email log keeps only that it was sent, and a salted fingerprint prevents repeating the same warning every day.

= Older versions =
* The changelog of versions 0.42.0 and earlier is in changelog.txt, in the plugin folder.

== Upgrade Notice ==

= 0.67.4 =
Removes the last <noscript> tags that could break the event and recipe pages on some servers. No database changes.

= 0.67.3 =
Fixes the bank file import button doing nothing in production. No database changes.

= 0.67.2 =
Second attempt at the bank file import that did nothing on some servers. No database changes.

= 0.67.1 =
Fixes importing a bank file that did nothing and registering an income for a family with nothing pending in an event. No database changes.

= 0.67.0 =
In the office installation, groups now come from the office credential. No database changes (a new option field, `origen`, is stored with each group).

= 0.66.5 =
Fixes the Treasury pages showing nothing below the round selector on some servers. No database changes.

= 0.66.4 =
Fixes the layout of the print window of the event participants. No database changes.

= 0.66.3 =
Download the list of event participants as an Excel file from the print window. No database changes.

= 0.66.2 =
Fixes texts shown in English in the Spanish language file; simpler sign-up filters. No database changes.

= 0.66.1 =
Notify by email those who have not paid an event sign-up; group IBAN and account holder; every grid sorts and filters by column. No database changes.

= 0.66.0 =
Print the shopping list of an event menu; order shop items from the supplier without waiting for payment; inventory with sorting, Excel export, mass actions and reserved units; faster pages. No database changes.

= 0.64.25 =
Customize the access emails from Group details. No database changes (one option per group).

= 0.64.23 =
My section in "My space" with a section selector, and fewer database queries. Secretary's office gets read-only access to My section (needs a section assigned). No database changes.

= 0.64.22 =
Deposit search and preselection when validating an order payment; only active payment methods offered. No database changes.

= 0.64.21 =
Choose the bank deposit when validating an order payment. No database changes.

= 0.64.20 =
Bank list layout adjusted. No database changes.

= 0.64.19 =
The bank list has an Action menu per transaction. No database changes.

= 0.64.18 =
Shop orders can be paid with a bank deposit from Treasury. No database changes.

= 0.64.17 =
Bank imports now offer a guided assignment of deposits carrying a family, order or event code. No database changes.

= 0.64.16 =
Bank deposits linked to an event and a family become event payments. No database changes.

= 0.64.15 =
Fixes a pop-up closing when choosing from a drop-down. No database changes.

= 0.64.14 =
Help text only. No database changes.

= 0.64.13 =
Safer payment of shop orders from the bank. No database changes.

= 0.64.12 =
Fixes plural texts. No database changes.

= 0.64.11 =
Complete translations and predictive search lists. No database changes.

= 0.64.10 =
Fixes choosing between two accounts at sign-in. No database changes.

= 0.64.9 =
Published events show how many people have enrolled. No database changes.

= 0.64.8 =
Link bank incomes to shop orders by hand; confirm and undo deliveries. No database changes.

= 0.64.7 =
Event places for Scouters and Support volunteers follow the team. No database changes.

= 0.64.6 =
New team function "Scouter without qualification" for events. No database changes.

= 0.64.5 =
Scouters who also have a family account (same email) can sign up their children to events from their scouter account. No database changes.

= 0.64.4 =
Event budget: support volunteers do not pay, like scouters. Drafts approved while support volunteers still paid go back to pending approval. No database changes.

= 0.64.3 =
Account selector at sign-in, family accounts see all their Treasury family minors, and a new event budget flow (Scouters do not pay, manual prices, approval instead of validation). Adds one column (created on update).

= 0.64.2 =
Qualification checks for the event team are only required with 10+ minors and 2+ nights. No database changes.

= 0.64.1 =
Fixes how registration and withdrawal dates dated today are validated. No database changes.

= 0.64.0 =
Step-by-step assistant to create events, with a "copy a previous event" option. No database changes.

= 0.63.0 =
New "My section" module (off by default): progression tracking for scouters. Adds one database table (created on update).

= 0.62.1 =
Treasury: family transactions in a window, "Mark as seen" for recent withdrawals and a type-ahead family selector when marking bank transactions as reviewed. No database changes.

= 0.62.0 =
Shop: payment methods are now chosen per group (settings screen). Existing groups keep transfer, Bizum and in person (plus the card terminal if it was on). No database changes.

= 0.61.0 =
Waiting list: optional sign-up without confirming the email (off by default). No database changes.

= 0.60.1 =
No database changes. The private area is shown in Spanish regardless of the site language.

= 0.60.0 =
No database changes. The per-person language choice and custom labels are removed: the private area uses the site language. Install the Catalan, Basque, Galician and Valencian language packs on the site to send emails in those languages.

= 0.59.3 =
No database changes. Catalan, Basque and Galician texts of the private area are no longer included.

= 0.59.2 =
No database changes.

= 0.59.1 =
Code review fixes only. No database changes.

= 0.59.0 =
New "Cash box and ledger" module, off by default (turn it on per group in Modules). Database change: new table asde_caja, created automatically on update.

= 0.58.1 =
Payments control without families with no active members; bank Excel with family member names. No database changes.

= 0.58.0 =
Bank report in Excel, linked bank movements and report changes. Database change: the bank movements table gets a new column (linked movement), added automatically on update.

= 0.57.1 =
Fixes: new members and leavers are shown at once, and budgets split only the yearly fee (registration and insurance pay the federation cost). No database changes.

= 0.57.0 =
Code review fixes, "Joins as a member" in the waiting list and login only with an active membership. Database change: the waiting-list table gets two new columns (member number and date it joined), added automatically on update.

= 0.56.0 =
Adds the "Group data" page and a new permission. The member number format now uses the group province (set it in Group data; Scouts de Balears keeps working with 07). No database changes.

= 0.55.0 =
Adds the budgets of each section and of the group (items, approval, real spending) and a new permission. Three new database tables (items, status, real spending).

= 0.54.0 =
Adds the "Budgets" tab to Treasury (fee split between the group and the sections). No database changes.

= 0.53.0 =
Adds the "Access management" page (Coordination, Secretary, Treasury) and three database tables (role permission changes, per-person permissions, access history). Nothing changes until someone uses it.

= 0.52.2 =
New mandatory declaration checkbox in the waiting list form. No database changes.

= 0.52.1 =
Layout fixes. No database changes.

= 0.52.0 =
Publishing an event no longer emails anyone unless you choose whom to notify. Adds a database column.

= 0.51.0 =
The shop's stock now lives in the general inventory (existing stock is moved automatically). Adds database columns.

= 0.50.0 =
Adds two tables (office sites only). Office credential and role (office sites only). New "Installation type" setting (group or office). Nothing changes for existing sites. No database changes.

= 0.49.0 =
Optional link to the public shop in the main menu. No database changes.

= 0.48.1 =
Layout of filters and action rows. No database changes.

= 0.48.0 =
New "Pedido de camisas" tab in the shop. Adds a table and a column (added automatically).

= 0.47.0 =
New "Reintegros" module (off by default). Adds a table; the new capabilities are added to the roles automatically.

= 0.46.0 =
Card terminal payment option in the shop. Adds a column to the shop orders table (added automatically).

= 0.45.0 =
Quantity and size drop-down in the shop. No database changes.

= 0.44.0 =
The shop no longer has its own uniform flow: shirt and badges are normal products. No database changes; old orders are kept.
= 0.43.0 =
New Intendente role and the unresolved-allergens reminder. No database changes; the role is added automatically.

= 0.42.0 =
Event material. Adds one table (created automatically); nothing else changes.

= 0.41.0 =
Recipe book for event menus. Adds five tables and one permission (created automatically); nothing else changes.

= 0.40.0 =
Event task calendar. Adds one table (created automatically); nothing else changes.

= 0.39.0 =
Uniforms becomes the Shop. The orders table is renamed from asde_uniformes to asde_tienda_pedidos, two tables for products and variants are added and the settings move automatically; nothing is lost. A column is added to the orders table for the payment reminder (created automatically).

= 0.38.0 =
Custom waiting list fields. Adds an encrypted column to the waiting list table (updated automatically).

= 0.37.1 =
Treasury accounts get payment reports for the whole group. No database changes.

= 0.37.0 =
Payment history per family, event payments in "Record payment", report links in Treasury and a formatted Excel for the payment control. No database changes.

= 0.36.1 =
Treasury can reopen an event's closed accounts. No database changes.

= 0.36.0 =
Event accounts, refunds and SEPA for events. Two new database tables (event expenses and cash advances) and new columns in events and SEPA remittances are created automatically on update.

= 0.35.1 =
Two-step verification becomes optional for every role (applied once). Fix for memberships ended in the CRM. No database changes.

= 0.35.0 =
New Events module, off by default. Four new database tables (events, registrations, budget lines and event payments) are created automatically on update.

= 0.34.0 =
New type from the bank review window, family search, "Member since" in the record and a fix for memberships ended in the CRM without a date. No database changes.

= 0.33.2 =
Internal clean-up, no change in use. No database changes.

= 0.33.1 =
Security hardening and coding-standards fixes. No database changes.

= 0.33.0 =
The SEPA bank account moves to the CRM record. No database changes; Treasury can move older authorizations with one button.

= 0.32.0 =
Waiting list module (off by default). Adds a new table for the waiting list (created automatically on update).

= 0.31.0 =
Lists refresh without reloading the page, territorial number on new members and next-section rule. No database changes.

= 0.30.0 =
Shopping lists: new items, emails on approval or rejection, "mark as bought" and CSV import that merges repeated items. Scouters order uniforms for their sections. Adds two columns to the shopping lists table (applied automatically on update).

= 0.29.0 =
Excel and printable reports, one-record-per-page reports, collapsible boxes, live search in People, grouped approval of changes and shirts from the inventory. Adds columns to the inventory and uniform tables and a predefined report (applied on update).

= 0.28.0 =
Text-only help in the pop-up window, with the full manual of each role inside the plugin; the illustrated manual is optional extra help uploaded separately. No database changes.

= 0.26.2 =
Code quality fixes from WordPress Plugin Check. No visible changes and no database changes.

= 0.26.1 =
Deactivating a user also deletes their password and their two-step verification. No database changes.

= 0.26.0 =
Contextual help on every page by role and a link to the full manual. No database changes.

= 0.25.1 =
Fixes an error 500 in "Dar acceso" for people with an unknown role in the CRM. No database changes.

= 0.25.0 =
Treasury without full reloads, payment deletion with history, payments report per member, Users section with sheets. Adds one column to the payments table and one predefined report.

= 0.24.0 =
New read-only report of repeated ID documents in wp-admin. No database changes.

= 0.23.1 =
Guardian required for minors, leaving emails to Treasury and the family, document check only inside the registration. No database changes.

= 0.23.0 =
Screens for CRM registrations, leavings and section changes. Off until enabled per group in wp-admin → Modules. No database changes.

= 0.22.0 =
CRM registrations (internal, off by default). Adds one table. No visible changes yet.

= 0.21.0 =
Adds the "already in the CRM?" check in People. Read-only: nothing is written to the CRM. No database changes.

= 0.20.1 =
Search the bank income in a window when registering a payment. No database changes.

= 0.20.0 =
Treasury and bank improvements and modules per group. Adds a table and two columns to the bank movements; all modules stay on.

= 0.19.1 =
Adds CSV import to the Inventory module. No database changes.

= 0.19.0 =
New Inventory module for scouters, Secretary, Coordination and Treasury. Three new tables are created on update.

= 0.18.2 =
No change in use: readme and code comments only.
