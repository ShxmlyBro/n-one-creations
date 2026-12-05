# Putting the website online (InfinityFree preview)

This guide puts the site on a free InfinityFree subdomain, for example
`https://nonecreations.infinityfreeapp.com`. Later, moving to paid Sri Lankan
hosting and your .lk domain uses the same steps (see the end).

Time needed: about 45 minutes the first time.

You need:

- The project on your Mac (this folder), with PHP working (`php -v`)
- **FileZilla** (free FTP program): https://filezilla-project.org (download "FileZilla Client" for macOS)
- Your Gmail App Password (the same one in your Mac's `.env`)

---

## Step 1: Create the hosting account

1. Sign up at https://www.infinityfree.com and verify your email.
2. In the client area click **Create Account**.
3. Choose **Subdomain**, type a name (e.g. `nonecreations`) and pick one of the free domain endings.
4. Finish the steps. Wait until the account shows **Active** (usually a few minutes).

SSL (https) is switched on automatically for free subdomains. You don't need to request a certificate.

## Step 2: Note your account details

In the client area, open your hosting account. Write these down somewhere private:

| What                                         | Where to find it              |
| -------------------------------------------- | ----------------------------- |
| FTP username (e.g. `if0_12345678`)           | Account details / FTP details |
| FTP password (your hosting account password) | Account details, click "Show" |
| FTP host                                     | `ftpupload.net`               |

## Step 3: Create the database

1. Open the **Control Panel** for the account, then **MySQL Databases**.
2. Create a database, e.g. `noc`. Its full name will look like `if0_12345678_noc`.
3. Note the **MySQL host name** shown on that page (looks like `sqlXXX.infinityfree.com`).
4. The MySQL **username** is your `if0_...` username and the **password** is the same hosting account password.

## Step 4: Prepare the files on your Mac

In the VS Code terminal, inside the project folder:

```bash
bash bin/package.sh
cd dist && rm -rf upload && mkdir upload && cd upload && unzip -q ../n-one-creations-upload.zip && cd ../..
php -r 'echo "APP_KEY=" . bin2hex(random_bytes(32)) . PHP_EOL . "INSTALL_TOKEN=" . bin2hex(random_bytes(16)) . PHP_EOL;'
```

The last command prints a new `APP_KEY` and `INSTALL_TOKEN`. Copy both lines.

Now create the live settings file:

1. In VS Code, open `dist/upload/live-env.example`.
2. **Save As** `dist/upload/.env` (same folder, file name exactly `.env`).
3. Fill it in:
   - `APP_URL=https://` + your subdomain (no slash at the end)
   - `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` from step 3
   - `MAIL_PASS=` your Gmail App Password (no spaces)
   - paste the `APP_KEY=` and `INSTALL_TOKEN=` lines you copied
4. Save. Keep `APP_DEBUG=false`.

> `dist/` is ignored by git and never part of the website package, so this `.env` stays on your Mac and the server only.

## Step 5: Upload with FileZilla

1. Open FileZilla: **File > Site Manager > New Site**
   - Protocol: FTP. Host: `ftpupload.net`. Port: `21`
   - Logon type: Normal. User and password: from step 2
   - Click **Connect**
2. Turn on **Server > Force showing hidden files** (so you can see `.htaccess` and `.env`).
3. On the right (server side), open the **htdocs** folder. Delete any default files there (such as `index2.html`).
4. On the left (your Mac), open `dist/upload`. Select **everything inside it** (including `.htaccess` and `.env`) and drag it into `htdocs`.
5. Wait until the "Queued files" tab at the bottom is empty and "Failed transfers" shows 0.

The `htdocs` folder should now contain `app`, `public`, `templates`, `.htaccess`, `.env` and the other folders.

## Step 6: Run the setup page

1. Open `https://your-subdomain/install`
2. Enter the `INSTALL_TOKEN` value.
3. Check the list. Every line should show a tick.
4. Click **Set up the database**.
5. Create your admin account. Use a new, strong password, not the one from your Mac.
6. **Turn the setup page off.** In FileZilla, right-click `htdocs/.env`, choose **View/Edit**, delete the `INSTALL_TOKEN=...` line, save and let FileZilla upload it. `/install` now shows "Page not found".

## Step 7: Test the live site

- Open the homepage, `/book`, `/contact` and `/privacy`.
- Make a real test booking with your own email. Both emails should arrive.
- Log in at `/admin`, confirm the booking with a transport cost, and check the confirmation email.
- In Admin > Settings, check the contact details.
- Delete the test booking afterwards: decline it, then use **Delete this booking permanently**.

## Step 8: Force https

Once `https://your-subdomain` works:

1. In FileZilla, View/Edit `htdocs/.htaccess`.
2. Remove the `#` from the start of these three lines:
   ```
   # RewriteCond %{HTTPS} off
   # RewriteCond %{HTTP:X-Forwarded-Proto} !https
   # RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```
3. Save. Visiting `http://your-subdomain` should now jump to `https://`.

If the site stops loading after this, put the three `#` back.

---

## Updating the site later

1. Make the change on your Mac and test it locally.
2. Run `bash bin/package.sh` and unzip it to `dist/upload` as in step 4. **Do not create a new `.env`.**
3. Upload with FileZilla, replacing the old files. Never overwrite or delete the `.env` on the server.
4. If the update added a database change (a new file in `database/migrations/`): add an `INSTALL_TOKEN=...` line to the server's `.env` again, open `/install`, click **Set up the database**, then remove the line.

## Backups (once a week)

1. Control Panel > **phpMyAdmin** > select your database > **Export** > **Go**. Keep the `.sql` file somewhere safe (not in this project folder).
2. Your code is already on your Mac. Keep a copy of the server `.env` in a password manager.

Free hosting has no automatic backups you can rely on, so don't skip this.

## Troubleshooting

| Problem                                           | Fix                                                                                                   |
| ------------------------------------------------- | ----------------------------------------------------------------------------------------------------- |
| Page looks unstyled, or every page is "Not Found" | `.htaccess` was not uploaded. Turn on hidden files in FileZilla and upload it again.                  |
| "Something went wrong" page                       | In FileZilla, open `htdocs/storage/logs/php-error.log` (View/Edit) and read the last lines.           |
| /install says database connection failed          | Check `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` in the server `.env` against step 3.                 |
| Emails don't arrive                               | Check spam. Check `MAIL_PASS` in the server `.env`. Look in `php-error.log` for "Mail to ... failed". |
| Forms say "Your session expired" every time       | `APP_URL` must start with `https://` and you must open the site with `https://`.                      |
| Testing tools can't reach the site                | InfinityFree shows bots a short browser check first. Use a normal browser.                            |

## Moving to paid hosting and your .lk domain later

The same package works on standard cPanel hosting:

1. Create the database in cPanel > MySQL Databases (and add the user to it with all privileges).
2. Upload the same files into **public_html** instead of htdocs (cPanel File Manager can also upload and extract the zip).
3. Create `.env` with the new database details and `APP_URL=https://yourname.lk`, then run `/install` and turn it off as above.
4. Point the domain to the host (your registrar sets the host's nameservers), and switch on **AutoSSL / Let's Encrypt** in cPanel.
5. Export the database from InfinityFree (phpMyAdmin > Export) and import it on the new host (phpMyAdmin > Import) to keep your bookings, settings and admin accounts.
