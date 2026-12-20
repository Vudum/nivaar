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

Staff page to track clients and service visits. Demo login: `nivaar` / `nivaar` (set at the top of `site/dashboard.php`; change it before real customers' details go in).

- **Add client:** name, WhatsApp number, house number, address, service, type of visit (new, complaint, AMC, follow-up), date, amount and repeat.
- **Status:** Planned → Completed → Payment requested → Payment received. The orange button on each visit moves it to the next step.
- **WhatsApp:** after adding a visit and after every status change, a ready message opens. Edit it if needed, then **Send on WhatsApp** or **Skip**.
- **Repeat visits:** if a visit repeats (every 1, 3, 4, 6 or 12 months), completing it plans the next one automatically.
- **History:** tap a client's name to see all their visits and when each status changed.
- **Website requests:** enquiries sent from the Contact page appear at the top, with **Add as client**.
- **Records** are saved in `nivaar-data/dashboard.json`, next to `public_html` (not public). Download that file from cPanel File Manager to keep a backup.
