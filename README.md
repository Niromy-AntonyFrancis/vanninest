# VanniNest for XAMPP

This independent student boarding application runs locally with PHP 8.1 or later, PDO MySQL, MySQL or MariaDB, HTML, CSS and plain JavaScript. No ChatGPT account, Node.js, Composer or cloud database is required. Photos are stored in the database. Icons and example images are bundled. Only external map, WhatsApp and optional email features need external services.

## Windows setup

1. Extract the ZIP. Copy the folder named vanninest into C:\xampp\htdocs. Check that C:\xampp\htdocs\vanninest\index.php exists. Avoid nesting two folders named vanninest.
2. Start Apache and MySQL in the XAMPP Control Panel.
3. Check config.php. The local defaults are 127.0.0.1, port 3306, user root, empty password and database vanninest. If you set a password or changed ports, enter your actual local values. Choose a new database name if an unrelated database already uses that name.
4. Open http://localhost/vanninest/setup.php on the same computer. Include your Apache port if different, for example http://localhost:8080/vanninest/setup.php.
5. Enter your administrator name, email and password. Select whether to include six fictional examples. Click Install VanniNest once. The installer creates the database and tables from private/schema.sql. No phpMyAdmin import is needed.
6. Sign in as the administrator. Sign out through the profile icon to register separate Owner and Student accounts using different email addresses. Use separate browser profiles if you want to demonstrate all roles simultaneously.
7. On later visits, start Apache and MySQL and open http://localhost/vanninest/. Keep the database running while you use the app.

For XAMPP on Ubuntu, use /opt/lampp/htdocs/vanninest and start XAMPP with sudo /opt/lampp/lampp start. The same localhost addresses apply.

## Demonstration

- Owner — choose List a room, add 3–6 different JPG, PNG or WebP photos up to 2 MB each, select facilities, submit and check My listings. Only owners can submit rooms.
- Administrator — open Review, check submitted details and potential duplicate addresses, then approve, request corrections or suspend. Review incoming reports and mark them resolved after investigation.
- Student — search by location, room type and budget. Use Filters for distance and facilities. Save a room with the heart, open its details, view the address on Google Maps or report incorrect details. Contact links appear for signed-in users on real submissions only.
- Owner — confirm zero vacancies to remove the listing from available results. Confirm a positive number to restore an approved listing. An owner reminder appears after 12 days. At 14 days without confirmation, the listing disappears from available search results. Editing property details requires another review.

Sample listings are fictional and exempt from expiry. They can be hidden in Filters or disabled by setting samples to false in config.php. New listings use straight-line distance calculated from the property pin. Older unpinned listings show owner estimates. Review covers the submitted details and does not certify physical safety or ownership.

## Password recovery

A signed-in user can change their password on the account page. For offline recovery, the trusted computer administrator should first verify the account holder and then run these commands in Windows Command Prompt, substituting the registered email.

    cd /d C:\xampp\htdocs\vanninest
    C:\xampp\php\php.exe private\recover.php student@example.com

On Ubuntu use /opt/lampp/bin/php private/recover.php student@example.com from the project folder. Open the printed link locally, adjusting the port or folder if needed. It is single-use and expires after 30 minutes. Keep it private.

Email links are optional and disabled by default. Configure a functioning PHP mail transport, mail_from and the trusted HTTPS base folder URL in config.php before enabling them. Real inbox delivery requires a configured mail transport. Registration does not verify ownership of an email address.

## Troubleshooting and scope

- Database connection error — check MySQL status, port, PDO MySQL and credentials. The installer needs table and database creation privileges.
- If setup shows PHP source, use the localhost URL through Apache. Do not open PHP files by double-clicking.
- If a large photo fails, check upload_max_filesize and post_max_size in the Apache PHP configuration. Restart Apache after changes.
- This package is for local coursework. Keep XAMPP local. Before internet deployment, remove setup and tests, restrict the database account, protect configuration outside the web root, configure HTTPS and email verification, review privacy and permissions, and arrange backups. No previous cloud accounts or real records are transferred.

## Tests

The optional tests/check.py suite creates sample users with known test passwords. Run it only on an empty, disposable installation, never on your working database. From a separate project copy, change the database name in config.php to a fresh test name. Run php -S 127.0.0.1:8123 in that folder with PHP on PATH. In another terminal in that folder run python -m pip install requests beautifulsoup4 and python tests/check.py. Delete the disposable test database after testing. Python is only for automated testing.

The suite checks setup, login, roles, searches, photos, reviews, reports, vacancy changes, reminder and expiry thresholds, and single-use recovery. Complete the planned usability pilot separately with five students and two owners on desktop and mobile. Record tasks, expected results, actual results and feedback.

## Source files

index.php contains the user interface. private/start.php handles the database and sessions. private/actions.php handles form submissions. private/browse.php contains the search and dashboards. assets contains styling, scripts, generated sample images and Lucide icons with their license.

## Photo gallery update

For an existing installation, back up the database and folder first. Copy the updated files over your existing vanninest folder, keeping your existing config.php. No reinstall or database reset is needed. Refresh the browser with Ctrl+F5. The app adds room_gallery automatically when first needed. If your database user cannot create tables, import private/gallery.sql once using phpMyAdmin in the existing database.

Owners must submit 3–6 distinct photos per listing. Retained photos count toward the total on edit. Select Remove on an old photo before submitting to delete it. The first remaining photo becomes the cover. Older listings keep their cover and need more photos on the next edit. Sample listings have fictional pins and utility estimates.

To allow six 2 MB files in a single request, open Apache > Config > PHP (php.ini) in the XAMPP control panel. Set post_max_size = 16M, upload_max_filesize = 2M or higher and max_file_uploads = 20. Restart Apache after changing settings.

## District search and account preferences

For an existing installation, back up your folder and database first. Copy the new files into the existing vanninest folder, retaining your configured config.php. Open index.php without reinstalling. The account preferences table is created on first use and requires CREATE permission.

Search covers the supported Vavuniya District areas in private/start.php. The district-wide option includes all supported areas. Individual areas match exactly. This is a property-area restriction. Visitors can search from anywhere. Owners select an area and the administrator should check that the street address matches it before approving. There is no GPS or automatic address verification. Older listings with an unrecognised area stay out of public search until their owner edits and resubmits them.

Choose room type and an inclusive monthly rent limit, then press Search. Filters adds minimum rent, campus distance and facilities. Every selected facility must match. In Account, save preferred facilities and choose Search with saved facilities. This does not change what a property offers. Owners set those details in My listings → Edit. Select No water bill only when the tenant pays no separate water charge. Retired facilities are hidden on old listings. No water benefit is inferred from an old selection. New installations include two fictional examples with this benefit if samples are enabled.
