# Maxcure Pest Control

Demo website, served at lvudum.com/nivaar/.

- `site/`: the finished pages (plain HTML, CSS and JavaScript)
- `source/build.py`: writes the HTML pages. Edit text here, then run `python3 source/build.py`

## Put it on your own hosting (any cPanel host)

1. cPanel > Git Version Control > Create. Paste this repository's clone URL, and keep the suggested path (for example `repositories/nivaar`). Do not clone it into `public_html` itself.
2. Manage > Pull or Deploy > Deploy HEAD Commit. This copies the website (`site/`) into `public_html`, so it opens at your domain.
   If `public_html` already has a folder named `nivaar`, the site goes there instead (that is how lvudum.com/nivaar works).
3. Open `yourdomain.com/login.php`. It asks for a setup code: in cPanel File Manager, open the `nivaar-data` folder (next to `public_html`) and copy the code from `setup-code.txt`. Then choose your own username and password. Only someone with the cPanel login can read that code, so a stranger cannot set the password first.

To update: Update from Remote, then Deploy HEAD Commit.

Business details (company name, address, GST number, bank account for "Pay To", terms, next invoice number) are set in the dashboard under **Settings**. They are saved privately in `nivaar-data/business.json`, never in GitHub. `site/business.php` only holds the starting values.

While `DEMO = True` in `source/build.py`, search engines are told not to list the site.

## Login and dashboard (yourdomain.com/login.php)

Staff page to track customers, service visits and invoices. Open it from the **Login** button on the website (the old address dashboard.php still works). The first time it opens, it asks you to choose a username and password. They are kept in `nivaar-data/login.json` (the password scrambled), never in GitHub. Change the password with **Password** at the top. Forgot it? Delete `login.json` in cPanel File Manager; the dashboard asks again, with a new setup code in `setup-code.txt`.

**Visits**
- **+ Add customer:** name, WhatsApp number, house number, address, service, type of visit (new, complaint, AMC, follow-up), date, amount and repeat.
- **Orange button:** moves a visit Planned → Completed → Payment requested → Payment received. The progress line on each visit shows the current step.
- **Invoice:** **Request payment** first opens the invoice, filled in from the visit. Each line has item, HSN/SAC, quantity and price; **+ Add another line** adds more. Choose GST (shown as SGST + CGST), the customer's GSTIN, and the due date. Invoices are numbered by financial year (26-27/70, 26-27/71, ...). The WhatsApp message includes a private link: the customer sees a tax invoice with the amount in words, Pay To bank details and signatory, and can print it or save it as a PDF. When the payment is received it shows Paid. **More → Invoice** opens it again later.
- **WhatsApp:** after each step a ready message opens. **Send on WhatsApp** opens WhatsApp and returns to the list; the visit then shows "✓ WhatsApp sent".
- **Change date** and **More → Cancel this visit** (with "also stop the repeat visits"). Cancelled visits stay in the customer's history.
- **Repeat visits:** completing a repeating visit plans the next one; its date can be changed on the message screen.
- **Today at a glance:** visits today, overdue visits, and money waiting for payment.
- **Website requests:** enquiries from the Contact page appear at the top, with **Add as customer**.

**Customers**
- Every customer with last service, next visit, number of visits and total charged (and what is still to pay). A customer's page lists every charge with its invoice. Filters: last service (3, 6, 12 months ago, or not yet), service, next visit, contract, and name/phone/area.
- Tick customers, choose a ready message or write one ({name}, {last_service}, {last_date} are filled in), then send it to each in turn.
- **Download as spreadsheet** for a backup or to open in Excel.

**Records** are saved in `nivaar-data/dashboard.json`, next to `public_html` (not public). Back it up now and then: download the spreadsheet, or use cPanel backups.
