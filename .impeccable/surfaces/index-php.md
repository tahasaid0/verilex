---
version: 1
slug: "index-php"
primary_target: "index.php"
related_targets: []
---

# Surface brief: VeriLex app shell + all app pages (analyze, report, history, review, account, users, logs, privacy, auth)
Mode: Operate. Audience: Turkish SME KVKK compliance staff (non-lawyers). Job: paste/upload a notice, see missing headings with evidence, fix and re-run; hand the PDF to a manager; request expert review. Constraints: strict CSP (no inline style/script), element IDs and data-* hooks kept, left sidebar stays on the left, disclaimer stays visible, Turkish copy unchanged except removing eyebrow labels.

## Direction contract
THESIS: Every VeriLex report is a security-printed document: serial-numbered, sealed, traceable. Refuses the generic blue SaaS card dashboard and the earlier "official letter" costume.
OWN-WORLD: Deep petrol security ink (#0f3940) owns the sidebar and report masthead, laid with fine guilloche line fields; cool green-grey ground, white work sheets with 1px rules, seal gold as the single accent for the active item and the rosette. State colours green/amber/red always paired with a line form (solid / dashed / hollow) and a text label. Public Sans throughout, tabular figures for serials and numbers.
STORY: User opens a report, reads the sealed score and serial at once, sees the single "Sıradaki adım" band, scans the 8 checks as a line-state ledger, opens one to see its evidence highlighted in the source, then downloads the PDF or requests expert review.
FIRST VIEWPORT: Report: left petrol sidebar; masthead sheet with guilloche field on its right, rosette seal (score) left, serial line + title + meta + count line; below it a petrol "Sıradaki adım" band with a gold action; then findings ledger (left) and source evidence (right). Analyze page: masthead sheet with the new-analysis form as the primary work area above the fold.
FORM: Güvenlik baskısı (tapu/noter guilloche security print), list position 4, seed:d9938170d06bd577
FINISH: "unreviewed and undocumented is unfinished; this build ends with the finish review, the verdict, DESIGN.md, and every shipping raster carrying its provenance"

Raises: from terminal-yellow-wayfinding (competitive): report opens with one "Sıradaki adım" band. From emission-line-rail (declined): state also carried by line form. From jet-age ticket wallet (declined): older versions stay, stamped "Önceki sürüm".
