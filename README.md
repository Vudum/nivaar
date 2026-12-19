# Maxcure Pest Control

Demo website, served at lvudum.com/nivaar/.

- `site/`: the finished pages (plain HTML, CSS and JavaScript)
- `source/build.py`: writes the HTML pages. Edit text here, then run `python3 source/build.py`

## Deploy on cPanel

1. Git Version Control > Create, with this repository's clone URL and the path `repositories/nivaar`.
2. Manage > Pull or Deploy > Deploy HEAD Commit. This copies `site/` to `public_html/nivaar`.

To update: push, then Update from Remote and Deploy HEAD Commit.

While `DEMO = True` in `source/build.py`, search engines are told not to list the site.
