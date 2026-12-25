# vanninest
VanniNest

Find · Stay · Belong

VanniNest helps University of Vavuniya students find rooms in Vavuniya District. Students can check how far a room is from campus, compare estimated monthly costs and see when the owner last confirmed availability.

What you can do

Role

Main actions

Student

Search by area, rent, room type, suitability, distance and facilities. Save favourites, compare up to three rooms, contact owners and leave reviews.

Property owner

Pin a property on the map, upload 3–6 photos, enter rent and utility charges, and update vacancies.

Administrator

Review listings, record manual identity checks, investigate reports and view dashboard statistics.

Visitors can browse without signing in. Key controls are available in English, Tamil and Sinhala. Some administrative and help messages remain in English.

How the search works

Location — The server checks new property pins against the Vavuniya District boundary. Students can search from anywhere. The Haversine formula estimates straight-line distance to campus. Walking and driving distances may differ.

Cost — The budget filter applies to monthly rent. The comparison table adds estimated water and electricity charges to rent and shows deposits and advance payments separately.

Availability — Approved listings with zero vacancies disappear from search. Owners receive a reminder after 12 days. After 14 days without confirmation, the listing stays hidden until the owner reconfirms availability. Fictional sample rooms are exempt from expiry.

Technology

VanniNest uses HTML, CSS and JavaScript for the interface, PHP with PDO for server-side processing, and MySQL or MariaDB for accounts, listings and photos. The map uses Leaflet, OpenStreetMap tiles and a local GeoJSON district boundary.

Run locally with XAMPP

These steps apply to the source version containing setup.php. Use PHP 8.1 or later with PDO MySQL enabled.

Copy the application folder into XAMPP's htdocs directory and name it vanninest. On Windows, check that C:\xampp\htdocs\vanninest\index.php exists.

Start Apache and MySQL in XAMPP.

Check the host, port, database name, username and password in config.php. Use an empty database for a fresh installation. The installer needs permission to create the database and tables.

Open the local setup page. Create an administrator account and select Include six fictional sample listings.

Click Install VanniNest, then open the homepage. On later visits, go straight to the homepage.

You can register separate student and owner accounts to test both workflows. Optional university email verification requires a configured mail service. Street map tiles require internet access.

Try a two-minute demo

Select Shared room, set the maximum rent to Rs. 10,000 and choose No water bill under Filters. With the sample data enabled, Sunrise Student Lodge should appear.

Clear the filters, select Show map and open a blue marker. The orange marker represents the campus.

Select Compare on two rooms, then choose Compare rooms. Check whether the room with the lowest rent also has the lowest estimated monthly total.

Where to make changes

File

Purpose

index.php

Navigation, account forms and listing pages

private/start.php

Database connection, supported areas, room types and facilities

private/browse.php

Search filters, sorting and availability rules

private/upgrade.php

District validation, distance calculation and cost estimates

assets/style.css

Colours, layout and responsive styling

assets/app.js

Map interactions, photo previews and comparison controls

assets/locale.js

Interface translations

assets/vanninest.webp

Website logo

Testing

The source version includes tests/check.py for automated workflow checks and tests/pilot.csv for recording usability observations. Run automated checks only on a separate copy with an empty test database. The script creates test accounts and changes listing data.

Hosting and GitHub

The separate hosting kit uses an HTTPS PHP server and an imported MySQL database. It has no local installer. Follow its private READ_FIRST.txt instructions. The current PHP project needs additional configuration before deployment to Vercel.

Keep credentials private. Exclude real database passwords, PRIVATE-ADMIN.txt, database exports and the hosting ZIP from GitHub. Share only the live HTTPS address with visitors.

Credits

Leaflet for interactive maps

OpenStreetMap contributors for map data

geoBoundaries for the Sri Lanka ADM2 boundary, derived from OpenStreetMap via Wambacher under ODbL 1.0

Lucide for interface icons
