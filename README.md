# Maxcure Pest Control

Demo website, served at lvudum.com/nivaar/.

- `site/`: the finished pages (plain HTML, CSS and JavaScript)
- `source/build.py`: writes the HTML pages. Edit text here, then run `python3 source/build.py`

## Deploy on cPanel

1. Git Version Control > Create, with this repository's clone URL and the path `repositories/nivaar`.
2. Manage > Pull or Deploy > Deploy HEAD Commit. This copies `site/` to `public_html/nivaar`.

To update: push, then Update from Remote and Deploy HEAD Commit.

While `DEMO = True` in `source/build.py`, search engines are told not to list the site.

## Dashboard (lvudum.com/nivaar/dashboard.php)

Staff page to track customers and service visits. Open it from the **Dashboard** button on the website. Demo login: `nivaar` / `nivaar` (set at the top of `site/dashboard.php`; change it before real customers' details go in). "How to use the dashboard" at the top of the page explains it in five steps.

**Visits**
- **+ Add customer:** name, WhatsApp number, house number, address, service, type of visit (new, complaint, AMC, follow-up), date, amount and repeat.
- **Orange button:** moves a visit Planned → Completed → Payment requested → Payment received. The progress line on each visit shows the current step.
- **WhatsApp:** after each step a ready message opens. **Send on WhatsApp** opens WhatsApp and returns to the list; the visit then shows "✓ WhatsApp sent".
- **Change date** and **More → Cancel this visit** (with "also stop the repeat visits"). Cancelled visits stay in the customer's history.
- **Repeat visits:** completing a repeating visit plans the next one; its date can be changed on the message screen.
- **Today at a glance:** visits today, overdue visits, and money waiting for payment.
- **Website requests:** enquiries from the Contact page appear at the top, with **Add as customer**.

**Customers**
- Every customer with last service, next visit and number of visits. Filters: last service (3, 6, 12 months ago, or not yet), service, next visit, contract, and name/phone/area.
- Tick customers, choose a ready message or write one ({name}, {last_service}, {last_date} are filled in), then send it to each in turn.
- **Download as spreadsheet** for a backup or to open in Excel.

**Records** are saved in `nivaar-data/dashboard.json`, next to `public_html` (not public).
