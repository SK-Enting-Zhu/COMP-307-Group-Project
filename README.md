# McClub

COMP 307 project, Group 12. Club discovery site for McGill students.

Site: https://fall2026-comp307-group12.cs.mcgill.ca/ (only works on the McGill VPN)

I started my part (feed and events) before anything else was pushed, so I had to make a few shared things just to get it running. I'm listing them here so we're on the same page. None of it is final, if you already did something differently tell me and I'll switch to yours.

## Folders

- html pages are at the root
- `css/` the styles, `style.css` is the common one (nav bar, tabs, buttons)
- `js/` the scripts, `common.js` is the common one
- `php/` the scripts the pages call, they only send back JSON
- `sql/` the tables

## Database

It's MySQL. Locally (XAMPP) make a database called `mcclub` in phpMyAdmin, then import `sql/shared.sql` first and after that `sql/club.sql`, `sql/feed_events.sql` and `sql/auth.sql`. Don't skip `auth.sql`, without it every page fails because the login check needs its column.

`php/db.php` does the connection, so in your php just put `require "db.php";` at the top and use `$conn`. It has the XAMPP login (root, no password). On the school server it picks up the real login from a file that isn't in the repo, so nobody has to edit `db.php` over there and the password stays off github.

The tables I figured we all need are in `shared.sql`. I only put the columns I saw in the wireframe, so add yours:

- `users`: id, full_name, username, email, password, tags, bio, photo, ticket (plus ticket_expires from `auth.sql`)
- `clubs`: id, name, description, tags, image, president_id
- `members`: club_id, user_id, role, joined

`tags` is one string like `Music,Chess,Film`, same for users and clubs.

There are two roles, `member` and `exec`. The president is the user in `clubs.president_id` and they're also an `exec` in `members`, so whoever creates a club should get added to `members` as `exec`.

## Login

It's the ticket method from class, Enting did the login and sign up (`php/auth.php`). Logging in saves a random ticket in `users.ticket` and in a cookie called `ticket`, and it's good for a week.

- `php/check.php` has `getUser($conn)` for the php scripts that answer JSON (it gives you the logged in user or stops with a "login" error), `requireLogin($conn)` for the php pages (it sends the browser to `login.html`), and `getRole($conn, $userId, $clubId)` which gives `member`, `exec`, or an empty string if they're not in the club.
- in `js/common.js`, `send(url, data, done)` does the POST. If the user isn't logged in it sends them to `login.html`.

## Page names

These are the names in the repo now, my links use them:

`index.html` (landing), `login.html`, `signup.html`, `foryou.php`, `myclubs.php`, `createclub.php`, `profile.html`, and for a club `about.html`, `feed.html`, `events.html`, `members.html`.

The club pages take the club id in the URL, like `feed.html?club=3`.

## Club header

The part at the top of a club page. It's `showHeader` in `js/club.js` and it's the same one on all four tabs. I put it back to how the wireframe has it: small image, name, tags, president, member count, and the Leave club and Manage buttons on the right. The big banner and the four boxes are gone.

Yvan, I had to change a few of your files for this (`js/club.js`, `css/club.css`, `about.html`, `js/about.js`, `js/clubform.js`, `php/club.php`, `php/members.php`). Each one has a "changes made by" line under your name saying what I touched:

- Leave club is in the header now, so I took the Leave club button off the about tab. After leaving you land on `myclubs.php`.
- Manage only shows for execs and opens your edit form on the about tab, so I took the Edit club button off too.
- Delete club is a button in that edit form now, and any exec can use it, not only the president.
- the contact email is gone from the edit form, since nothing showed it after the Contact button went.
- leaving a club or getting removed from it also deletes your RSVPs for that club's events, otherwise the "interested" count stays wrong.

## Text size

`style.css` had `font-size: 20px` on the whole page, which made the club pages way bigger than the wireframe. I moved it to the nav bar only, so the nav still matches for you, my clubs and create club, and everything under it is back to the normal size.

## Feed and events (Yu Fei)

These are `feed.html` and `events.html`. For now each one has its own copy of the nav bar and the tabs.

Execs can post, edit and delete announcements and events. Everyone in the club can comment and RSVP. The Google Maps part (our external API) is on the events tab, and the key is at the top of `js/events.js`.

## School server

It runs nginx instead of Apache, but nothing really changes for us. Our files go in `~/app` and the database there is called `comp-307-db`. One thing to watch: don't start anything on port 3000, the site stops showing if something is running there.
