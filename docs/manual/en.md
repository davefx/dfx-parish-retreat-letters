---
title: "DFX Parish Retreat Letters: the manual"
plugin_version: 26.12.13
language: en
translation: es.md
---

# DFX Parish Retreat Letters: the manual

In many parish retreats there is a moment that nobody who has lived it forgets: the evening when each attendant receives a bundle of letters from the people who love them. Their wife, their parents, their children, the friend who invited them... Collecting those letters used to mean envelopes passed from hand to hand, phone calls, emails with attachments lost in someone's inbox and a lot of goodwill. This plugin does that job.

Each attendant gets a private link. Whoever wants to write to them opens it, writes the letter (or attaches a photo, a PDF or a Word document) and sends it. The letter is stored encrypted, and nobody can read it on screen: the team only sees who sent it and when, and prints it when the time comes. Everything else (permissions for the team, the contact log, returning letters when someone doesn't go, cleaning up when the retreat is over) is built around that idea.

I wrote this manual for version 26.12.13. The plugin is free and lives on [WordPress.org](https://wordpress.org/plugins/dfx-parish-retreat-letters/).

The screenshots come from a demo parish, St. Mary's, which is getting its Lenten Retreat 2027 ready. Your retreats and your attendants will be different, but the screens will be the same. Every name in them is made up.

## Contents

1. [How it works](#how-it-works)
2. [Installation](#installation)
3. [Profiles and permissions](#profiles-and-permissions)
4. [Retreats](#retreats)
5. [Access management and invitations](#access-management-and-invitations)
6. [Attendants](#attendants)
7. [Importing and exporting attendants (CSV)](#importing-and-exporting-attendants-csv)
8. [The letter form](#the-letter-form)
9. [Letters: printing, deleting and returning](#letters-printing-deleting-and-returning)
10. [Withdrawals, reactivations and the end of the retreat](#withdrawals-reactivations-and-the-end-of-the-retreat)
11. [Global settings](#global-settings)
12. [Privacy and compliance](#privacy-and-compliance)
13. [Security and encryption](#security-and-encryption)
14. [A retreat from start to finish](#a-retreat-from-start-to-finish)
15. [Troubleshooting and FAQ](#troubleshooting-and-faq)

## How it works

1. **You create a retreat** with its name, place and dates, and add the attendants (one by one or importing a CSV file).
2. **Each attendant has a private address** for receiving letters. You copy it from the attendants list and send it to their family and friends, usually through their emergency contact. The plugin can even write that message for you.
3. **Whoever writes opens the link** in any browser, without signing up. They write the letter in a simple editor or attach photos and documents, solve a little sum to prove they are not a robot, and send it.
4. **The letter is stored encrypted.** The admin area only shows who sent it, when and what kind of letter it is; never what it says.
5. **The team prints the letters** during the retreat. Every print is logged with the user, the date and the IP address.
6. **The letters are handed out** whenever the team decides.

Everything lives under the **Retreats** menu of the WordPress dashboard. You don't need to create pages or posts: the plugin serves the letter form itself.

Every page of the plugin also has a **Manual** button at the top right. It opens a shorter version of this manual inside WordPress, in the user's language and adapted to what their profile can do.

## Installation

You need WordPress 5.0 or later and PHP 7.4 or later, with the OpenSSL extension (practically every hosting has it). In your WordPress admin, go to **Plugins → Add New**, search for "DFX Parish Retreat Letters", click **Install Now** and then **Activate**. The database tables are created on activation.

The plugin is translated into Spanish, Catalan, Basque, Galician, English, Portuguese, French, Italian and German: both the admin area and the letter form.

### Before the first letter: HTTPS and the encryption key

Two things to sort out before you hand out any link.

**HTTPS.** The address of each attendant carries a secret code. Make sure your site works over HTTPS, so that code never travels unencrypted.

**The encryption key.** On activation, the plugin generates a random key, keeps it in the database and shows a notice with a line like this one:

```php
define( 'DFXPRL_ENCRYPTION_KEY', 'a-long-random-string' );
```

Copy that line into `wp-config.php` (above the line that says "That's all, stop editing!"). That way the key isn't stored in the same place as the encrypted letters, and a stolen copy of the database is useless without it. Do it **before you receive any letters**, and keep a copy of the key somewhere safe: a letter encrypted with a key can only be read with that same key. If the key is lost, so are the letters. (There is more on this in [Security and encryption](#security-and-encryption).)

Then have a look at **Retreats → Global Settings** and **Retreats → Privacy & Compliance**, and create your first retreat.

## Profiles and permissions

Permissions are granted **per retreat**: someone can run one retreat and see nothing of another. Besides the plugin administrators, there are three profiles.

| What can be done | Plugin administrator | Retreat manager | Message manager | Read only |
|---|---|---|---|---|
| Create and delete retreats | Yes | No | No | No |
| Edit the retreat settings and its custom fields | Yes | Yes | No | No |
| Grant and revoke permissions, send invitations | Yes | Yes | No | No |
| See the attendants list and the letter counts | Yes | Yes | Yes | Yes |
| Add, edit, withdraw and reactivate attendants | Yes | Yes | No | No |
| Import and export CSV files | Yes | Yes | No | No |
| Record the paper letters received | Yes | Yes | Yes | No |
| Write in the contact log | Yes | Yes | Yes | No (only reads it) |
| Copy the message URL and the invitation message | Yes | Yes | Yes | Yes |
| Print and delete letters | Yes | Yes | Yes | No |
| Return letters by email | Yes | Yes | Yes | No |
| Empty the retreat once it is over | Yes | Yes | No | No |
| Global settings, and Privacy & Compliance | Yes | No | No | No |

### Plugin administrator

WordPress administrators are plugin administrators, and so are the users given global retreat management in **Retreats → Global Settings → User Management**. They see every retreat and are the only ones who can create or delete retreats, change the global settings and the privacy options.

### Retreat manager

Has full control of their retreat: settings, attendants, letters and permissions. They don't see other retreats or the global settings. This is the profile for whoever leads the team.

### Message manager

The profile for whoever looks after the letters: they print them, delete them if needed and return them by email when an attendant withdraws. They see the attendants list and can open each attendant's record in restricted mode, where they can only change the number of paper letters received, the custom fields they are allowed to edit and the contact log.

### Read only

For people who need to look things up without changing anything: for example, whoever hands out the links to the families. They see the attendants (active and withdrawn), the letter counts, the custom fields open to message managers and the contact log, and they can copy each attendant's message URL and invitation message.

If an attendant has no URL yet, a read-only user who copies it gets one generated; but an existing URL is never replaced, so the links already handed out keep working. They can't open, print or download letters, and they don't see the retreat settings or its permissions. In the attendants list they get a **View** button instead of **Edit**.

The team members don't need any special WordPress role: a plain Subscriber account is enough, and the plugin shows them the **Retreats** menu as soon as they have a permission on a retreat.

## Retreats

### The retreats list

**Retreats → All Retreats** lists the retreats you have access to, with their place, dates and number of active attendants. You can search by name. **Edit** opens the retreat settings (retreat managers and above), **Attendants** opens the list of attendants and **Delete** removes the retreat (plugin administrators only). Clicking the name of the retreat takes retreat managers to the settings and everybody else to the attendants.

![The retreats list, with three retreats of the demo parish and the Edit, Attendants and Delete buttons](images/en/retreats-list.png)

### Creating or editing a retreat

Plugin administrators create retreats from **Retreats → Add New**. The first fields are the basics and what the letter writer will see on the form:

![The first fields of a retreat: name, place, dates, the message for letter senders, the legal disclaimer and the multilingual form option](images/en/retreat-basics.png)

| Field | What it is for |
|---|---|
| Retreat Name, Location, Start Date, End Date | The basics. The name and the dates are required, and the end can't be earlier than the start. The form shows them to the writer. |
| Custom Message for Letter Senders | Text shown above the form. Use it to explain what the letter is for, when it will be handed out or which tone works best. HTML is allowed. |
| Legal Disclaimer Text | If you write one, the form shows it with a checkbox that must be ticked before sending. It is a good place to explain how the letter will be handled. HTML is allowed. |
| Disclaimer Acceptance Text | What appears next to that checkbox. By default, "I accept the terms and conditions". |
| Multilingual Form | When on (the default), the writer sees the form in their browser's language, or in the one they pick from a selector. When off, the form is always in the main language of the site. |

Save with **Add Retreat** (or **Update Retreat** when editing). **Manage Attendants**, next to it, takes you to the attendants list.

### Translations of the retreat texts

The custom message, the disclaimer and its acceptance text are written in the main language of the site. If the form is multilingual, under **Translations of These Texts** you can write a version for each of the other languages. Languages that already have text are marked "(written)".

![The translations of the retreat texts, with the Spanish version of the message for letter senders open](images/en/retreat-translations.png)

When a language is left empty, the form uses an automatic translation by DeepL (if you have set a DeepL key in the global settings) or, failing that, the original text. Each automatic translation is made once and kept; it is only made again if you change the original. Only these retreat texts are ever sent to DeepL, never letters or personal data. With a DeepL key, each language also gets a **Translate automatically** button that fills in its fields from the original, so you can review them before saving.

### Notes and the message request template

**Enable Notes Field** adds a notes field to each attendant, shown in the list and included in the CSV files. **Enable Internal Notes Field** does the same with notes that never leave the admin area: they are neither imported nor exported.

The **Message Request Template** is the text the team sends to each attendant's family to ask them to write (and to pass the link on to others). When it has any text, the attendants list shows an **Invitation Message** button for each attendant, with the template filled in with their details and their link. Under the field you have every placeholder you can use: the attendant's name and details, the emergency contact's, `[messages_url]` for the link, the retreat's name and dates, and one per custom field (`[tshirt]` in the demo).

![The notes options and the message request template, with the list of placeholders under it](images/en/retreat-template.png)

### The letter return email

When an attendant withdraws, their letters can be returned to whoever wrote them (if they left their email). **Letter Return Email Subject** and **Letter Return Email Text** are that email. They come filled in with a default text that you can adapt, with placeholders such as `[sender_name]`, `[attendant_name]`, `[retreat_name]` or `[message_date]`. If you empty them, the default text is used. See [Returning letters by email](#returning-letters-by-email).

![The subject and text of the email that returns a letter, with its placeholders](images/en/retreat-return-email.png)

### Header, footer and look of the form

The last fields of the retreat change how its letter form looks. **Custom Header Block** and **Custom Footer Block** let you pick a reusable block, a template part or a pattern to show above and below the form (you create them in **Appearance → Editor → Patterns**); if you don't pick any, those of the global settings are used. **Additional Body Classes** adds CSS classes to the `<body>` of the form, so you can give it a different look with your theme's CSS.

![The header, footer and body class fields of a retreat](images/en/retreat-appearance.png)

These three fields only appear when **Per-Retreat Customization** is on in the global settings.

### Custom attendant fields

Each retreat can add its own fields to the attendant record: T-shirt size, group, allergies, whether they need a lift... Click **Add Field** and fill in the card.

![Three custom fields of the demo retreat: an options list for the T-shirt size, a yes/no field and a long text field for diet and allergies](images/en/custom-fields.png)

| Setting | What it does |
|---|---|
| Name and Slug | The name is what everybody sees. The slug identifies the field in CSV files and in the request template, as `[slug]`. |
| Type | Text, long text, number, date, yes/no or options list (one option per line). |
| Visible to | Retreat managers only, or message managers too. Read-only users see the fields visible to message managers. |
| Editable by | The same choice. A field can't be editable by more people than can see it. |
| Show in attendants list and Sortable | Adds a column to the list, and lets it be sorted by that column. |
| Import from CSV and Export to CSV | Whether the field is read from, or written to, CSV files. |

**Remove field** deletes the field and its values for every attendant when you save the retreat. You'll be asked to confirm.

### Deleting a retreat

Only plugin administrators can delete a retreat, with **Delete** in the retreats list. The retreat goes with all its attendants and all its letters, and there is no way back: to confirm, you have to type the exact name of the retreat. If what you want is to reuse it next year with the same settings, use [Empty Retreat](#emptying-the-retreat) instead.

## Access management and invitations

The **Access Management** box, on the right of the retreat settings, shows who has a permission on the retreat and lets you grant new ones. Each person appears with their profile and who gave it to them.

![The Access Management box, with a read-only user, a message manager and a retreat manager, and the tabs to grant access](images/en/access-management.png)

To change someone's profile, choose another one in their drop-down: the change applies straight away. **Revoke** removes their permission. Nobody can change or revoke their own permission, and retreat managers can't change those of the other retreat managers (plugin administrators can).

### Giving access to someone who already has an account

In **Grant Access → Existing Users**, search by username, email or name (at least two letters), pick the person and the profile (**Retreat Manager**, **Message Manager** or **Read Only**) and click **Grant**.

### Inviting someone new

In **Invite New Users**, write their email, pick the profile and click **Send Invitation**. They receive an email with a link that is valid for 7 days. When they open it, they write their name and click **Accept Invitation**: if their email already belongs to a user of the site, they simply get the permission; if not, an account is created for them and they receive their login details by email.

Invitations not yet accepted appear under **Pending Invitations**, with their expiry date, and can be cancelled. Expired ones are cleaned up on their own. Granting and revoking permissions, and every step of an invitation, go to the audit log.

## Attendants

### The attendants list

The **Attendants** button of a retreat opens its list. At the top you have the number of attendants and the letter count: how many letters have arrived through the website, how many of them are still to be printed, and the total including paper letters. There are two tabs, **Attendants** (the active ones) and **Withdrawn attendants**.

![The attendants list of the demo retreat, with the letter summary at the top and the buttons of each attendant on the right](images/en/attendants-list.png)

| Column | What it shows |
|---|---|
| Name and Surnames | Each click on the header sorts by name, by surnames, and then the same in reverse. When not all columns fit, the surnames go under the name. |
| Date of Birth, Emergency Contact, Invited By, Incompatibilities | The details of the record. Incompatibilities are the attendants it's better not to put together (same table, same room). |
| Notes and Internal Notes | If the retreat has them enabled. |
| Messages | Letters received through the website and, in brackets, those not yet printed. Clicking the header sorts by total or by letters pending printing. |
| Physical Letters | Paper letters received outside the website. |
| Total Letters | The sum of the two previous columns. Sort by it to find who has few letters. |
| Contact Log | A notebook icon with the number of entries. Click it to open the log. |
| Custom fields | Those marked "Show in attendants list" that you are allowed to see. |

On a computer the list scrolls inside its own pane, like a spreadsheet: the headers, the names and the buttons always stay in sight. On a phone, each attendant becomes a card with the full name on top and no empty values, and a **Sort by** drop-down appears.

Each attendant has these buttons, depending on your profile:

- **Edit** (or **View**, for read-only users) opens the record.
- **Messages** opens their letters (retreat and message managers).
- **Invitation Message** shows the request template filled in with their details, ready to copy. It only appears if the retreat has a template.
- **Generate Message URL** or **Copy Message URL**: see [The message URL](#the-message-url-and-the-invitation-message).
- **Withdraw**: see [Withdrawals](#withdrawals-reactivations-and-the-end-of-the-retreat) (retreat managers).

### Searching, filtering and sorting

The search box looks in the name, the surnames, the emergency contact, who invited them and the incompatibilities. **Filters** opens one filter per field, including the notes and the custom fields you can see: text fields are filtered by what they contain, options lists and yes/no fields with a drop-down, and numbers and dates with a From/To range (you can fill in just one end). Click **Apply Filters** to apply them. Clicking any column header sorts by it.

![The filters of the attendants list, including the custom fields T-shirt size, Needs a lift and Diet and allergies](images/en/attendants-filters.png)

### Reordering columns and editing in the list

Retreat managers can drag the column headers by their handle (it appears when you hover over them). The order is saved for everyone using that retreat, and **Restore default order** puts it back.

You can also edit many values without opening the record: click the cell, change it and press **Enter** to save (**Esc** cancels; in long texts, **Ctrl+Enter** saves). Retreat managers can edit the name, surnames, date of birth, who invited them, incompatibilities and notes; both retreat and message managers can edit the paper letters; custom fields follow their own edit setting.

### Adding or editing an attendant

**Add New Attendant**, at the top of the list, or **Edit** in an attendant's row, open the record. Name, surnames and date of birth are required, as are the emergency contact's first name and phone. The emergency contact is usually the person who receives the link for the letters (the attendant's wife, a parent...). The record also includes who invited them, incompatibilities, notes, the custom fields and the number of **Physical Letters Received**.

![The record of an attendant, with their details, the emergency contact, the custom fields, the number of paper letters, the link to their letters and their contact log](images/en/attendant-edit.png)

Under the fields you have the number of letters received (with a link to them), the message URL and the contact log. If a field fails validation, the form keeps everything you typed and you only need to fix that field.

Message managers open the record in restricted mode: they can only change the paper letters, the custom fields they are allowed to edit and the contact log. Read-only users see everything locked, with a **Back to Attendants** button.

### The message URL and the invitation message

Each attendant has a unique address, something like `https://yourparish.org/messages/<secret-code>`, and it is the only way in to write to them. The code is long and random: it can't be guessed. The URL is created with the attendant and keeps working until they are withdrawn or deleted.

**Copy Message URL** copies it to the clipboard with the attendant's initials at the end (for example, `…/messages/<code>/#TR`), so you know whose link it is without showing their name. If an attendant has no URL yet, the button says **Generate Message URL**. Share the link only with people who should write: anyone who has it can send letters to that attendant.

The most comfortable way to send it is the **Invitation Message** button: the request template of the retreat, filled in with the attendant's details and link. **Copy Message** copies it, ready to paste into an email or a WhatsApp message.

![The invitation message for Thomas Reid, with the retreat's template filled in with his details and his link](images/en/invitation-message.png)

### Contact log

Asking for letters means a lot of phone calls: "Called his wife on Tuesday, she will send the link to his brothers", "No answer, try again on Thursday". The contact log is where the team writes that down, so nobody calls the same family twice and nobody is left without a call. Open it from the **Contact Log** column of the list or from the record.

![The contact log of Thomas Reid, with two entries by two members of the team](images/en/contact-log.png)

Retreat and message managers add entries with a date and a description (**Add Entry**). Whoever writes an entry can edit it for 15 minutes and delete it at any time; edited entries are marked "(edited)". Retreat managers can edit or delete any entry and see the full change history, deleted entries included. Read-only users can read the log, but not write in it.

### What the other profiles see

A message manager sees the same list, but without **Edit** (they get **View** with the restricted record), **Withdraw**, **Import CSV** or **Export CSV**:

![The attendants list as a message manager sees it: the buttons are View, Messages, Invitation Message and Copy Message URL](images/en/attendants-message-manager.png)

A read-only user doesn't get **Messages** either, because they can't open letters:

![The attendants list as a read-only user sees it: only View, Invitation Message and Copy Message URL](images/en/attendants-read-only.png)

## Importing and exporting attendants (CSV)

### Importing

**Import CSV**, in the attendants list, opens the import page. The page itself reminds you of the columns and formats it accepts.

![The import page, with the required and optional columns, the note about date formats and the file field](images/en/import-csv.png)

- The first row must have the column names. They can be in any order, in English or in the admin language, and columns the plugin doesn't recognise are ignored.
- The required columns are Name, Surnames, Date of Birth, Emergency Contact Name and Emergency Contact Phone.
- It can also have the emergency contact's surname, email and relationship, Invited By, Incompatibilities, Notes and any custom field marked for import (with its slug as the column name).
- The file can be up to 2 MB.

**Dates.** The accepted formats are YYYY-MM-DD, DD/MM/YYYY, MM/DD/YYYY, DD-MM-YYYY, MM-DD-YYYY and DD.MM.YYYY. A date like 01/10/2025 could be 1 October or 10 January: choose how to read it in **Date Format Preference** or, better still, use YYYY-MM-DD. When the import finishes, it warns you about any ambiguous date it found.

**Attendants who already exist.** A row with the same name, surnames and date of birth as an attendant of the retreat doesn't create a duplicate: it updates their emergency contact and custom fields. Rows that match a withdrawn attendant are left alone.

At the end you get how many attendants were added, how many were updated and which rows had errors, with their line numbers.

### Exporting

**Export CSV** downloads the active attendants with their details, their message URL, the number of letters and the custom fields marked for export. Internal notes are never exported. The file has personal data and the private links: keep it safe, and delete it when you no longer need it.

## The letter form

This is the page people see when they open an attendant's link. No account on the website is needed. At the top they have the attendant's name, the retreat and the custom message of the retreat; if the form is multilingual, a **Language** selector at the top right (changing language doesn't reload the page, so nothing already written is lost).

![The letter form for Thomas Reid, with the retreat's message, the sender's name and email, the text editor, the security check and the legal disclaimer](images/en/letter-form.png)

The writer fills in their name and, if they want, their email (twice, to avoid typos). The email is stored encrypted and is only used to tell them about any problem with their letter, such as returning it if the attendant doesn't finally go. Then they choose the type of letter:

- **Text Message**: an editor with bold, italic, underline, lists and undo. They can paste text from Word or Google Docs, and images too.
- **File Upload**: photos or documents (PDF, DOC, DOCX, TXT, JPG, PNG and GIF). The form tells them the largest size the server accepts.

![The same form with File Upload chosen: a field to attach files, with the allowed types and the size limit](images/en/letter-form-files.png)

Last come the **Security Check**, a simple sum (users logged in to the website don't get it), and the legal disclaimer, if the retreat has one: the send button stays disabled until its box is ticked. After **Send Confidential Message**, a page confirms that the letter has arrived.

To prevent abuse, each IP address can only send a limited number of letters in a short time. If someone gets blocked after several attempts, a plugin administrator can lift the block in **Privacy & Compliance → Reset All Rate Limits**. If the attendant has been withdrawn, the form says that letters are no longer accepted for them; an address with a code that doesn't exist gives a "not found" error.

## Letters: printing, deleting and returning

### The letters of an attendant

The **Messages** button of each attendant opens their letters. For security, the list never shows what a letter says: only who sent it, their email (if they left it), whether it is text or files, when it arrived and whether it has been printed. You can filter by type, search by sender and sort by any column, including the print status (unprinted letters first).

![The letters of Thomas Reid: two text letters and two with files, two of them already printed](images/en/messages-list.png)

### Printing

Click **Print**. A new tab opens with the letter ready to print, decrypted at that moment, and the browser's print dialog appears. When you close it, the tab closes on its own. Letters are printed with a **To/From** header, so a sheet that gets lost in a pile can always be returned to its owner. How it is printed depends on what the letter is:

| The letter is... | How it is printed |
|---|---|
| Text written in the form | As text, with the To/From header above. |
| A single PDF | The PDF itself, with its first page slightly reduced inside a frame and the To/From header above it, outside the letter. The header can be switched off in the global settings. |
| A single Word document (.docx) | The browser draws it and prints it like a PDF, with the same header, without downloading anything. Only if it can't be drawn is a download link offered. |
| A single text file (.txt) | As text in a fixed-width typeface, inside a frame, under the header. |
| A single picture (JPG, PNG or GIF) | On an A4 sheet in the orientation of the picture (upright, even if it was taken with a phone), inside a frame, under the header. |
| Several pictures | Each on its own sheet, without splitting any picture across two pages. |
| Several files that are not all pictures, or an old Word document (.doc) | They are downloaded in a ZIP file named after who the letter is for and who it's from. Inside there is also a text file saying it. |

This is how a letter written in the form comes out:

![A printed text letter: To Thomas Reid, From Mum, and the text of the letter](images/en/printed-text-letter.png)

And this, a letter sent as a PDF. The header goes outside the frame, so it's clear it is not part of the letter:

![The first printed page of a PDF letter: the To/From header at the top and the letter, slightly reduced, inside a frame](images/en/printed-pdf-letter.png)

A child's drawing sent as a picture is printed on a landscape sheet, because the drawing is landscape:

![A drawing printed on a landscape A4 sheet, with the To/From header above the frame](images/en/printed-picture-letter.png)

The documents and pictures are prepared for printing by the browser of whoever prints, without loading the server, and the letter never leaves that computer. Use an up-to-date browser (Edge, Chrome, Firefox or Safari). Internet Explorer is not supported and won't show the letters.

### Print history

The print status of each letter tells you whether it has been printed, how many times and when it was printed first. Click it to see the full history: who printed it, when and from which IP address.

![The print history of a letter printed twice, by two members of the team](images/en/print-history.png)

Print each letter only once if you can, and keep the paper copies safe until you hand them out.

### Deleting a letter

**Delete** removes the letter, its files and its print history. It can't be undone.

### Returning letters by email

When an attendant withdraws (they end up not going on the retreat, for example), their letters can be returned to the people who wrote them, as long as they left their email. In the letters of a withdrawn attendant, **Return by email** returns one letter and **Return all by email** returns all those that can be returned.

Before anything is sent, a preview shows the recipient, the subject, the text and the attachments: text letters go as an HTML document attached, and letters with files, with the original files. The subject and text are those of the retreat (see [The letter return email](#the-letter-return-email)).

![The preview of a returned letter: recipient, subject, the text of the email and the attached letter](images/en/return-letter.png)

Once the email is sent, the letter is deleted from the system. If sending fails, the letter is kept and the error of the mail server is shown. If the letter had already been printed, you're reminded to destroy the paper copy. Letters without an email are marked "No email: cannot be returned".

In the **Withdrawn attendants** tab, **Return pending letters by email** returns the letters of every withdrawn attendant at once. If any of them can't be returned, you're told which one and why, and it stays in the system.

## Withdrawals, reactivations and the end of the retreat

### Withdrawing an attendant

If someone is not going on the retreat, click **Withdraw** in their row. Nothing is deleted. The attendant moves to the **Withdrawn attendants** tab, with the date and who withdrew them; they can no longer be edited and their link stops accepting letters. Their letters stay, and can still be printed or returned, and so does their contact log, which stays open.

![The Withdrawn attendants tab, with two withdrawn attendants, their letters and the Return pending letters by email button](images/en/attendants-withdrawn.png)

From that tab you can **Reactivate** an attendant (they go back to the list and their link works again) or **Delete Permanently**. Only withdrawn attendants can be deleted. If they still have letters that can be returned by email, you're offered to return them first; if that isn't possible (because the return failed, for example), you can delete them without returning them, after a confirmation that goes to the audit log.

**Withdraw All Attendants**, in the list, does the same with the whole retreat. To confirm, you have to type "WITHDRAW ALL ATTENDANTS".

### Emptying the retreat

Once the end date of the retreat has passed, retreat managers get the **Empty Retreat** button. It permanently deletes every attendant, active and withdrawn, with their letters, files, print history, contact log and custom field values. The retreat keeps its settings, its custom fields and its team, ready for next time.

To confirm, you have to type the exact name of the retreat. If there are still letters from withdrawn attendants that can be returned by email, you're offered to return them first; those that can't be returned can then be deleted without returning them.

## Global settings

**Retreats → Global Settings** is for plugin administrators only.

![The global settings: header and footer of the form, body classes, the PDF header, the DeepL key and global retreat management](images/en/global-settings.png)

| Setting | What it does |
|---|---|
| Per-Retreat Customization | When on, each retreat can have its own header, footer and body classes. When off, every retreat uses those of this page. |
| Default Header Block and Default Footer Block | A reusable block, template part or pattern to show above and below the letter form. If you don't pick one, the theme's header and footer are used. |
| Additional Body Classes | CSS classes for the `<body>` of every letter form. The page always has the `dfxprl-message-form` class too. |
| Add PDF Header | Adds the To/From header to letters that are PDFs, Word documents or pictures. It's done by the browser of whoever prints, with no load on the server. On by default. |
| DeepL API Key | Optional. Lets the texts of each retreat be translated automatically into the language of whoever opens the form. The free plan, DeepL API Free (500,000 characters a month), is more than enough. It can also be defined in `wp-config.php` as `DFXPRL_DEEPL_API_KEY`. |

Under **User Management** you give or take away global retreat management. Whoever has it is a plugin administrator: they see every retreat and can create new ones. Permissions for a single retreat are given from that retreat's settings, as explained in [Access management](#access-management-and-invitations).

## Privacy and compliance

**Retreats → Privacy & Compliance**, also for plugin administrators only, gathers everything related to data protection.

![The Privacy & Compliance page: the compliance status, the statistics, the retention policy, the privacy tools and the recent audit activity](images/en/privacy-compliance.png)

- **Compliance Status Overview**: encryption, IP anonymisation, retention policy and audit log at a glance, with statistics of the stored data.
- **Data Retention Policy**: how many days letters are kept (from 30 to 3,650; 0 to keep them forever) and how many days the audit log is kept (from 365 to 3,650). Anything older is deleted automatically. The writers' IP addresses are always anonymised after 30 days.
- **Manual Cleanup**: runs right now the cleanup that is otherwise run every day.
- **Rate Limit Management**: unblocks anyone who went over the sending limit of the form.
- **Personal Data Export/Erasure**: searches by the sender's name or email to answer GDPR access and erasure requests. To erase, you have to type "ERASE ALL DATA". The content of the letters is not exported in plain text, because it is encrypted.
- **Recent Audit Activity**: the latest logged events. The log keeps identifiers and initials, never what the letters say.

## Security and encryption

- The text of the letters and their files are encrypted with AES-256 and authenticated with HMAC-SHA256 before being stored. The writer's email is stored encrypted too.
- Letters are only decrypted to print them or to return them by email. There is no on-screen preview, so nobody can read them over your shoulder.
- The encryption key is created when the plugin is activated. Move it to `wp-config.php` as `DFXPRL_ENCRYPTION_KEY` and keep a copy somewhere safe: if the key is lost, the letters can't be recovered.
- If the key in `wp-config.php` and the one in the database don't match, a warning appears. You can correct the one in `wp-config.php` or click **Remove Database Key and Use wp-config.php Key**; anything encrypted with the other key will no longer be readable.
- Permissions, invitations and every operation on retreats, attendants and letters go to the audit log.

## A retreat from start to finish

1. **Weeks before.** Create the retreat (or empty last year's), write the message for letter senders, the legal disclaimer and the request template. Give each member of the team the profile they need.
2. **Registration.** Add the attendants, or import them from a CSV file.
3. **Asking for letters.** Copy each attendant's **Invitation Message** and send it to their emergency contact. Write down in the contact log who you have called and what they said.
4. **Follow-up.** Sort the list by **Total Letters** to find who has few letters, and call again if needed. Record the paper letters in **Physical Letters**.
5. **Withdrawals.** If someone finally doesn't go, withdraw them and return their letters by email.
6. **During the retreat.** Print the letters (sort by **Messages** to see the ones still to be printed) and get them ready to hand out.
7. **Afterwards.** Destroy any spare copies and click **Empty Retreat**, so the personal data is deleted and the retreat is ready for next time.

## Troubleshooting and FAQ

### Who can read the letters?

Nobody, on screen. They can only be printed, and only by plugin administrators and by that retreat's retreat managers and message managers. Every print is logged.

### A relative says the link doesn't work

Check that they copied the whole address and that the attendant hasn't been withdrawn. If they get "Too many requests", ask them to wait a while, or reset the limits in **Privacy & Compliance**.

### Uploading files gives a size error

The limit is set by the server, and the form shows it. Ask them to send smaller files, or fewer at a time. Whoever manages the hosting can raise PHP's `upload_max_filesize` and `post_max_size`.

### Sending a letter with files says "Access denied"

It's usually a firewall such as Wordfence: it checks every uploaded file and, now and then, takes a photo or a PDF for PHP code by chance. The form sends the letters to the address `/wp-json/dfxprl/v1/letters` of your site, so whoever manages the site can add a firewall exception just for that address. The plugin checks on its own that each file is of an allowed type, and stores it encrypted.

### I can't see the Invitation Message button

It only appears if the retreat has a **Message Request Template**.

### I can't edit an attendant

Either they have been withdrawn (reactivate them first) or your profile doesn't allow it: message managers can only edit some fields, and read-only users can't edit anything.

### I can't see the Empty Retreat button

It only appears to retreat managers, and only once the end date of the retreat has passed.

### I've lost the encryption key

The letters encrypted with it can't be recovered. That's why it's worth keeping a copy of `wp-config.php`, or of the key alone, somewhere safe.

### Is the form in my language?

The form is translated into Spanish, Catalan, Basque, Galician, English, Portuguese, French, Italian and German. The texts of each retreat have to be written or translated by you (or by DeepL; see [Translations of the retreat texts](#translations-of-the-retreat-texts)).

Found a mistake, or missing something? Tell me in the [WordPress.org support forum](https://wordpress.org/support/plugin/dfx-parish-retreat-letters/) or on [GitHub](https://github.com/davefx/dfx-parish-retreat-letters/issues).
