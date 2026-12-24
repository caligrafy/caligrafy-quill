# Notifications: web push and email

> Source: Caligrafy Quill wiki - https://github.com/caligrafy/caligrafy-quill/wiki/Notifications
> Bundled with the caligrafy-quill Claude plugin. Content preserved from the wiki; formatting cleaned.

**Notifications** reach your users when none of your pages are open, for a book due tomorrow, a reservation ready or an
order shipped. One call, `Caligrafy\Notify::user()`, sends the message on every channel the user turned on. **Web push**
shows a notification on their phone or computer with the browser closed, and **email** goes to an address they
confirmed. Since 2.15.0. Since 2.27.0 it also reaches the person's iPhones, iPads and Android phones when the project has
its own app, as
[Phone and tablet apps](https://github.com/caligrafy/caligrafy-quill/wiki/9.9.7-Phone-and-Tablet-Apps#notifications) explains.

**Since 2.26.0** web push needs `php caligrafer.php add push` once (web-push and an HTTP client). Without it, emails still go out and push is skipped with a message in the log. `php caligrafer.php doctor` says when the VAPID keys are set but the SDK is missing.

## With Claude

```text
/caligrafy-quill:new-capability Every morning at 8, tell the administrators how many books are due today or late, and add a "Turn on alerts" button to the loans page
```

Claude writes the capability that calls `Notify::user()`, the job in `application/config/schedule.php`, the button
with `public/js/notify.js`, and adds `Route::capabilities()` and `Route::notifications()` to `web.php`. It runs
`php caligrafer.php platform install` and `php caligrafer.php notify keys --subject mailto:<you>` on your computer
(Caligrafy Cloud makes its own keys).

**Check**

+ `php caligrafer.php notify status <your user id>` shows `push` `configured: true`.
+ After *Turn on alerts* in your browser, `php caligrafer.php notify test <your user id>` answers `"push": 1` and a
  notification appears.
+ `php caligrafer.php schedule run <job>` prints `ok`.

## By hand. Tell the administrators what is late, every morning

Every morning at 8 in New York, each administrator of **Bookshelf** hears how many loans are due today or late. Start
from [Scheduled jobs](https://github.com/caligrafy/caligrafy-quill/wiki/Scheduled-Jobs#example) (the `loans` table) and
an administrator (`permissions` 1, [Authentication](https://github.com/caligrafy/caligrafy-quill/wiki/9.1-Authentication)).
The commands run in the Docker server of the Quickstart. Without Docker, drop `docker compose exec dev-box`.
The whole lesson, with a page and Caligrafy Cloud, is
[course lesson 15](https://github.com/caligrafy/caligrafy-quill-course/wiki/15-Reminders).

**1. Turn notifications on, once.**

```bash
docker compose exec dev-box php caligrafer.php platform install
docker compose exec dev-box php caligrafer.php notify keys --subject mailto:you@example.com
```

`notify keys` prints ` Web push keys written to .env (VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY, VAPID_SUBJECT=mailto:you@example.com).
Keep them: new keys cut off every subscribed browser`. When you run it again, it keeps them.

**2. The routes.** Add them to `application/config/routing/web.php`, below `Route::auth(...)`.

```php
    Route::capabilities();      // what notify.js calls (/capabilities)
    Route::notifications();     // the pages the emails link to: /notify/confirm/{token}, /notify/unsubscribe
```

**3. The capability.** Write `application/services/Loans/RemindLoans.php` (the course's, lesson 15).

```php
<?php

use Caligrafy\Capability;
use Caligrafy\Context;
use Caligrafy\Database;
use Caligrafy\Notify;
use Caligrafy\Service;

// remind_loans: tells the administrators which books are due today or late; a scheduled job runs it every morning
#[Capability(
    name: 'remind_loans',
    description: 'Notifies every administrator of the loans due today or late, by push and email. Returns how many loans are due today, how many are late, and how many administrators got the message.',
    scope: 'loans:write',
    level: 1
)]
class RemindLoans extends Service
{
    public function handle(array $input, Context $context)
    {
        $today = date('Y-m-d');
        $due = Loan::whereNull('returned_at')->where('due_on', $today)->count();         // SELECT COUNT(*)
        $late = Loan::whereNull('returned_at')->where('due_on', '<', $today)->count();
        if ($due + $late === 0) {
            return array('due' => 0, 'late' => 0, 'notified' => 0);
        }
        $books = $due + $late;
        $message = array(
            'title' => $books === 1 ? '1 book to bring back' : "$books books to bring back",
            'body' => "$due due today, $late late. Open the loans to see who has them.",
            'url' => '/loans',
            'tag' => 'loans-due'
        );
        $notified = 0;
        foreach (Database::table('users')->where('permissions', '>=', 1)->pluck('id') as $admin) {
            $sent = Notify::user($admin, $message);
            if ($sent['push'] > 0 || $sent['email']) {
                $notified++;
            }
        }
        return array('due' => $due, 'late' => $late, 'notified' => $notified);
    }
}
```

A job has nobody signed in, so the capability finds the people it notifies itself.

**4. The schedule.** Add the job to `application/config/schedule.php`.

```php
<?php
return array(
    array('name' => 'clear-returned-loans', 'capability' => 'clear_returned_loans', 'input' => array('days' => 365),
        'cron' => '0 3 * * *', 'timezone' => 'America/New_York'),
    array('name' => 'remind-loans', 'capability' => 'remind_loans', 'cron' => '0 8 * * *', 'timezone' => 'America/New_York'),
);
```

**5. The button.** Push needs the user's permission, asked from a click. Add to the loans page of
the course, `application/views/Loans/index.pug`, at the end of `block content`.

```pug
    button.btn.btn-primary#alerts(type='button') Turn on alerts
    script(src=$home . 'public/js/notify.js')
    script.
      document.getElementById('alerts').addEventListener('click', async () => {
        await Notify.enable()          // on an iPhone, it shows the steps to the Home Screen itself (2.42.0)
      })
```

**6. Try it.** Sign in as the administrator, open `http://localhost:8080/loans`, press *Turn on alerts* and allow notifications. Then send a test.

```bash
docker compose exec dev-box php caligrafer.php notify test 1          # 1: the administrator's user id
```
```json
{
    "push": 1,
    "email": false,
    "skipped": null
}
```

A *Notifications work* message appears. With a loan due today or late, run the job.

```bash
docker compose exec dev-box php caligrafer.php schedule run remind-loans     # remind-loans: ok
docker compose exec dev-box php caligrafer.php call remind_loans             # {"data": {"due": 0, "late": 1, "notified": 1}}
```

Before any browser turned push on, the same calls answer `"push": 0` and `"notified": 0`. Nothing is sent, and nothing
fails.

**Check**

+ `docker compose exec dev-box php caligrafer.php notify status 1` lists `"browsers": 1` under `push`.
+ The *1 book to bring back* notification opens `/loans` on a tap.
+ The table `caligrafy_notifications` has one line per message (never its body).

## Sending with `Notify::user`

```php
$result = Caligrafy\Notify::user($userId, array(
    'title'   => 'Kindred is due tomorrow', // required, at most 80 characters
    'body'    => 'Bring it back by Friday.', // required, at most 300 characters
    'url'     => '/books/3',               // opened on a tap: a path of the app, or an https:// address
    'tag'     => 'loan-17',                // optional: a new message with the same tag replaces the old one
    'urgency' => 'high',                   // optional: low, normal (default) or high
    'inbox'   => true,                     // 2.32.0, optional: false sends it without keeping it in the inbox
));
// array('push' => 1, 'email' => true, 'inbox' => 42, 'skipped' => null)
```

+ `$userId` is the id `$context->userId()` gives (in a job, the id of each user it works for).
+ `push` is how many browsers and phones got it, `email` says whether an email was sent, and `inbox` is the id it is
  kept under in the user's inbox (2.32.0, null when it is not kept).
+ A delivery failure never throws. A bad message throws `ServiceError::invalid` with the fields.
+ At most `NOTIFY_RATE_PER_HOUR` messages per user and hour (30). Above it nothing is sent or kept
  (`'skipped' => 'rate'`).
+ At most `MAIL_RATE_PER_HOUR` emails for the whole app per hour (2.30.0, empty = no limit). Above it the email is
  not sent (its status is `rate-limited`) and the push still goes.
+ Every call is logged in `caligrafy_notifications` (who, the title, the tag and what each channel did, never the
  body), kept 30 days.
+ Without the tables (`platform install`) nothing is sent and nothing fails.
+ When you delete a user (or, with `Auth::accounts`, when their account is deleted on the other site), call `Caligrafy\Notify::forget($userId)`. Their browsers, address, choices, log and inbox go.

### The inbox, notifications inside your app (2.32.0)

Every message `Notify::user` sends is also kept for the user to read inside the app, whatever channels they turned
on, as a bell with a count and a list with the newest first. There is nothing to set up beyond `platform install` (the
deploy step runs it on Caligrafy Cloud).

```php
Caligrafy\Notify::inbox($userId, 30);          // items (id, title, body, url, tag, created_at, read), unread, more
Caligrafy\Notify::inbox($userId, 30, $lastId); // the next page: the ones older than that id
Caligrafy\Notify::unread($userId);             // how many are not read
Caligrafy\Notify::read($userId, array(41, 42)); // marks these read (only the user's own); answers the unread count
Caligrafy\Notify::read($userId);               // marks every one read
```

+ Each user keeps their newest 200 messages, for 90 days.
+ A message sent with `'inbox' => false` is not kept, which suits a test or a one-time code. `notify_test` sends that way.
+ The page draws the bell and the list itself, in its own look. The framework gives the data, never the design.

From a page, call the two capabilities through `notify.js`.

```js
const box = await Notify.inbox({ limit: 20 })   // { items, unread, more }
await Notify.read(box.items.filter(n => !n.read).map(n => n.id))
await Notify.read('all')
```

### Settings

| `.env` | Default | |
|---|---|---|
| `NOTIFY_CHANNELS` | `push,email` | The channels the app offers |
| `NOTIFY_RATE_PER_HOUR` | `30` | Messages per user and hour |
| `VAPID_PUBLIC_KEY`, `VAPID_PRIVATE_KEY`, `VAPID_SUBJECT` | empty | Written by `notify keys` and never replaced (new keys cut off every subscribed browser) |
| `APP_URL` | empty | The app's address, for the links of emails sent by jobs and the command line (Caligrafy Cloud sets it) |
| `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM` | | The emails' server and sender. Without them email reports `not-configured` and push still works. Caligrafy Cloud sets them for an app that has no `MAIL_HOST` of its own (sender `<name>-app@caligrafy.com`) |
| `MAIL_RATE_PER_HOUR` | empty | The most emails the app sends in an hour, counted in the cache (2.30.0). Empty or 0 means no limit. Caligrafy Cloud sets it with the mail it gives |

On **Caligrafy Cloud** each app gets its web push keys at its first deploy, kept across deploys.

| Command | |
|---|---|
| `php caligrafer.php notify keys [--subject mailto:you@example.com]` | writes the web push keys to `.env`, once |
| `php caligrafer.php notify test <user id>` | sends that user a test message on every channel they turned on |
| `php caligrafer.php notify status <user id>` | the channels, the browsers, the email address and whether it is confirmed |

### `notify.js`

| | |
|---|---|
| `Notify.status()` | `unsupported`, `install-needed` (iPhone and iPad outside the Home Screen app), `denied`, `off` or `on` |
| `Notify.enable()` | asks permission, subscribes this browser, saves it and returns the new status. Call it from a click. On an iPhone or iPad outside the Home Screen app (2.42.0), it shows the steps to add the app there and returns `install-needed`; `Notify.enable({ guide: false })` shows nothing |
| `Notify.guide({ name, text })` | the dialog with the steps to the Home Screen, where Apple allows alerts (2.42.0), in the words of the browser it runs in (2.42.1): Safari on iOS 26 (the round ⋯ button, then Share, and Open as Web App kept on), older Safari, Chrome, Edge or Firefox, or the browser inside another app such as Gmail, which cannot add to the Home Screen (open the page in Safari first, with a Copy the link button). `name` is the app's name in the last step; `text` replaces the words (`title`, `lead`, `more`, `share`, `other`, `add`, `webapp`, `open`, `inapp`, `copy`, `copied`, `close`; `{device}` is iPhone or iPad) |
| `Notify.disable()` | unsubscribes this browser |
| `Notify.test()` | sends a test message to the signed-in user |
| `Notify.email(address)` | sets the address and emails a link to confirm it (24 hours) |
| `Notify.channel('email', false)` | turns a channel off (or on) |
| `Notify.info()` | what `notify_status` answers |
| `Notify.inbox({ limit, before })` | the signed-in user's inbox, newest first, as `items`, `unread`, `more` (2.32.0) |
| `Notify.read(ids)` | marks these ids read (`Notify.read('all')` marks every one) and answers `{ unread }` (2.32.0) |

It registers `public/sw.js`, which shows the message with the browser closed and, on a tap, focuses a tab of its
address or opens one. Keep an in-page banner for when a page is open, because notifications are for when it is not.

### Email

+ **Only to a confirmed address.** `Notify.email()` (the `notify_email_set` capability) sends a link valid 24 hours,
  used once. Nothing else is sent there before.
+ **Unsubscribe in one click.** Every email has a signed link and the `List-Unsubscribe` and `List-Unsubscribe-Post`
  headers that mail apps show as a button (`Route::notifications()` answers them).
+ **In your app's look.** The emails take the colors, font and corners of your
  [design style](https://github.com/caligrafy/caligrafy-quill/wiki/Design-Styles) (`DESIGN_STYLE`), else Caligrafy's.

### Built-in capabilities

They ship with the framework, so pages, REST and the JS client use them with no code of yours. Each acts only on the
signed-in user's own data. None is an MCP tool, because only a browser can subscribe or open a link.

| Capability | Input |
|---|---|
| `notify_status` | none (answers the channels and their state) |
| `notify_subscribe` | the browser's `PushSubscription` JSON |
| `notify_unsubscribe` | `endpoint` |
| `notify_register_device` | `provider` (`apns` or `fcm`), `token`, `name` (a phone app turns push on, 2.27.0) |
| `notify_forget_device` | `token` (a phone app turns push off, 2.27.0) |
| `notify_email_set` | `email` (sends the confirmation) |
| `notify_email_confirm` | `token` (public, from the email's link) |
| `notify_preferences` | `channel`, `enabled` |
| `notify_inbox` | `limit` (1-100, 30), `before` (an id, for the next page) (2.32.0) |
| `notify_read` | `ids` (separated by commas) or `all: true` (2.32.0) |
| `notify_test` | none (not kept in the inbox) |

### Where push works

Push works in Chrome, Edge and Firefox on computers and Android, in Safari on Mac, and in Safari on iPhone and iPad once
the app is added to the Home Screen ([install to home screen](https://github.com/caligrafy/caligrafy-quill/wiki/7.-Views#install)). A
device that is off gets the message when it comes back, within 24 hours. Push needs HTTPS (or `localhost`).

## Common mistakes

+ **`Notify.enable()` does nothing.** It was called on page load, and browsers ask permission only from a click.
+ **`"push": 0` for everyone.** No browser turned push on yet, or the VAPID keys changed (`notify keys` was run on a new
  `.env`), so every browser must turn it on again.
+ **Emails from a job have no links.** `APP_URL` is empty, so set it to the app's address.
+ **`"email": false`.** The user has no confirmed address, `MAIL_*` is not set, or the app reached
  `MAIL_RATE_PER_HOUR` this hour (2.30.0).
+ **Nothing on iPhone.** The app must be added to the Home Screen, and served over HTTPS.

## Related pages

+ [Scheduled jobs](https://github.com/caligrafy/caligrafy-quill/wiki/Scheduled-Jobs)
+ [Background jobs](https://github.com/caligrafy/caligrafy-quill/wiki/Background-Jobs)
+ [Views, install to home screen](https://github.com/caligrafy/caligrafy-quill/wiki/7.-Views#install)

>[Back to the documentation](https://github.com/caligrafy/caligrafy-quill/wiki)
