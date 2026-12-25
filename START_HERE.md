# VanniNest · University demonstration

For a new installation, copy the vanninest folder into your XAMPP htdocs directory. Start Apache and MySQL. Open http://localhost/vanninest/setup.php, create an administrator and include sample rooms. See README.md for detailed Windows and Ubuntu instructions.

For an upgrade, export a database backup and keep a copy of the old project folder. Extract the new vanninest folder alongside your old installation. Copy the previous config.php into vanninest so the app connects to your existing database. If you enabled email links, update public_url to the new folder. Sign in again after switching folders. Open http://localhost/vanninest/ and refresh with Ctrl+F5. The database account needs CREATE and ALTER privileges on first launch. No database reset is necessary. Restore both backups together to roll back.

## Five-minute demonstration

1. On Explore, choose Shared room and a maximum rent of Rs. 10,000. Under Filters select No water bill. The fictional Sunrise Student Lodge should appear with samples enabled. The budget limits rent alone. Utilities appear separately.
2. Clear filters, choose Show map, select a blue marker and open the listing. The orange dot represents the campus. District zooms out to the whole boundary. Compare two or three rooms to see rent, estimated bills, deposit and advance. An advance may cover a future month's rent, so confirm terms with the owner.
3. Switch between English, Tamil and Sinhala. The main search controls, navigation and listing labels change. Some help, validation, administrator and account messages remain in English. User text is not translated.
4. Use different browser profiles for owner, administrator and student. Register an owner and submit three different photos, a district location and costs. Try latitude 6.92 and longitude 79.86 to demonstrate rejection. Use 8.765 and 80.412 for a fictional in-district test pin, about 0.72 km from campus. Do not publish private information in a demonstration.
5. As administrator, open Review to see statistics, check the address against the pin, inspect the photos and approve the test listing. The owner identity checkbox records an independent manual check. Use it only after checking the person's identity. Listing approval alone does not verify identity or property ownership.
6. Sign in as a student to save the approved room, publish a rating and review, and open Notifications after the owner updates vacancies. Reviews are limited to one per student account per real listing, can be edited and can be removed by administrators. There is no proof of residence requirement.
7. Change the owner's vacancy count to zero. The listing leaves available results. Approval decisions and vacancy updates appear inside the app on page refresh. Owners also see reconfirmation reminders after 12 days. Real listings expire after 14 days without confirmation.

## Verification and mapping

Student email verification is optional. Register a student account using a vau.ac.lk address or subdomain. Configure PHP mail and a trusted mail_from in config.php and restart Apache. Account → Send verification code sends a single-use code valid for 15 minutes. A university mailbox proves access to that mailbox only. The local demo can run without outbound email.

Leaflet 1.9.4 is bundled under its included license. Street tiles come from https://tile.openstreetmap.org and require internet. Tile requests reveal the map area to the provider. The local district outline, pins, distance calculation and location checks work without tiles. The server tests coordinates against the polygon. It cannot establish which building is actually being rented. Older listings without pins must be edited to appear on the map. The configured campus reference in private/upgrade.php is approximate, based on the university contact page at https://www.vau.ac.lk/contact-us/ and location code QC56+F78. The Haversine formula estimates straight-line distance. It does not calculate road routes.

Boundary attribution © OpenStreetMap contributors, Wambacher via geoBoundaries gbOpen LKA ADM2, 2017 geography, feature LK-44 extracted as assets/district.json under ODbL 1.0. See assets/boundary-source.json, https://www.openstreetmap.org/copyright and https://opendatacommons.org/licenses/odbl/1-0/. Confirm the boundary and campus reference before a public rollout.

## Usability pilot

No participant results are claimed. Invite five students and two owners with consent. Use fictitious accounts and data. Ask each person to complete a task without hints. Record completion, time, mistakes and one suggested improvement in tests/pilot.csv. Account → Usability feedback stores the latest score and comment per account. Administrators can view responses under Review. Feedback is linked to the account. Use participant codes in the CSV, keep completed research data outside htdocs and remove test data after assessment.

## Code guide

- private/upgrade.php adds columns and tables, validates the pin and calculates distance and cost totals.
- private/events.php handles email codes, owner checks, alerts, reviews and feedback.
- private/panels.php displays the dashboard, account tools, comparison and listing details.
- private/browse.php runs the search. private/start.php defines areas, room types and facilities.
- assets/app.js controls the map, comparison and photos. assets/locale.js contains translations. assets/style.css controls the light appearance.
- tests/check.py uses a disposable database only. Never point it at the working installation.

This is a local coursework build. See README.md before any deployment.
