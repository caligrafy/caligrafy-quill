<?php
/**
 * Human.php
 * Tells people from programs on the public forms that send email or create accounts (2.36.0)
 * @copyright 2026
 *
*/

namespace Caligrafy;

/**
 * Class Human (2.36.0)
 * A capability declared human: true (sign-up, "forgot your password", a waitlist...) answers a visitor only when the
 * page they sent it from was a real page of the site, opened by a person:
 *   - the form carries the fields of human() (in a Pug view: =human() next to =csrf()): a token signed with APP_KEY
 *     that says when the page was shown, and a trap field that people never see and programs fill;
 *   - the token is at least HUMAN_MIN_SECONDS old (3: nobody types an email that fast), at most HUMAN_MAX_SECONDS
 *     (7200), and serves three times at most (the Cache counts: a person may correct a field and send it again);
 *   - with TURNSTILE_SITE_KEY and TURNSTILE_SECRET_KEY, the form also shows Cloudflare Turnstile, and its answer is
 *     checked with Cloudflare (it stops browsers driven by programs, which the other checks cannot). Its answer serves
 *     once: a page that sends the form with JavaScript calls turnstile.reset() after each answer.
 * Signed-in people, tokens, the command line, jobs and queues are never asked: only visitors are. REST and MCP visitors
 * have no page, so a capability declared human: true refuses them.
 *   Human::problem($fields)                 null, or why the fields fail: trap, token, fast, expired, reused, challenge
 *   Human::once('reset-mail', $email, 3600)  true the first time in the window: one email per address, whatever asks
 */
class Human
{
    /** The fields human() writes and the checks read */
    const TOKEN = '_human';
    const TRAP = 'cq_website';
    const TURNSTILE = 'cf-turnstile-response';
    const FIELDS = array(self::TOKEN, self::TRAP, self::TURNSTILE);

    /** How many times one page's token serves (a form sent again after a correction) */
    const USES = 3;

    /** The message a refused visitor reads: the same whatever failed, so that a program learns nothing */
    const MESSAGE = 'We could not check that a person sent this form. Reload the page, wait a moment and try again.';

    /**
     * What a refused visitor reads: the application's text 'human.refused' in their language when its lang files have
     * one (application/lang/<code>.json), else MESSAGE
     */
    public static function message()
    {
        try {
            if (Lang::has('human.refused')) {
                return (string) Lang::get('human.refused');
            }
        } catch (\Throwable $e) {
        }
        return self::MESSAGE;
    }

    /** @var callable|null tests: fn ($secret, $response, $ip) => bool instead of asking Cloudflare */
    public static $turnstileCheck = null;

    /** @var callable|null tests: fn () => int instead of time() */
    public static $clock = null;

    /**
     * The hidden fields of a form checked for a person (the helper human() prints them), with the Turnstile widget when it is set up
     */
    public static function fields()
    {
        HttpCache::keepPrivate();   // the token is this visitor's: a page that carries it is never shared by a cache
        $html = "<input type='hidden' name='" . self::TOKEN . "' value='" . self::token() . "'>"
            . "<div class='cq-human-trap' aria-hidden='true' style='position:absolute;left:-10000px;top:auto;width:1px;height:1px;overflow:hidden'><label>Leave this empty <input type='text' name='" . self::TRAP
            . "' value='' tabindex='-1' autocomplete='off'></label></div>";
        $site = self::siteKey();
        if (self::challenge()) {
            $html .= "<div class='cf-turnstile' data-sitekey='" . htmlspecialchars($site, ENT_QUOTES) . "' data-language='" . htmlspecialchars(self::language(), ENT_QUOTES) . "'></div>"
                . "<script src='https://challenges.cloudflare.com/turnstile/v0/api.js' async defer></script>";
        }
        return $html;
    }

    /**
     * A new token: when it was made, a random nonce and their signature
     */
    public static function token($at = null)
    {
        $payload = (int) ($at ?? self::now()) . '.' . bin2hex(random_bytes(12));
        return $payload . '.' . self::sign($payload);
    }

    /**
     * The Human fields among a request's inputs
     */
    public static function pick(array $input)
    {
        return array_intersect_key($input, array_flip(self::FIELDS));
    }

    /**
     * Inputs without the Human fields (what a capability receives)
     */
    public static function strip(array $input)
    {
        return array_diff_key($input, array_flip(self::FIELDS));
    }

    /**
     * Why the fields of a form fail, or null when they pass. Each pass counts one of the token's USES.
     * @param array $fields the Human fields the form sent (pick())
     * @param string $ip the visitor's address, sent to Turnstile
     */
    public static function problem(array $fields, $ip = '')
    {
        if (trim((string) (is_scalar($fields[self::TRAP] ?? '') ? ($fields[self::TRAP] ?? '') : 'x')) !== '') {
            return 'trap';
        }
        $token = $fields[self::TOKEN] ?? '';
        if (!is_string($token) || !preg_match('/^(\d{9,12})\.([0-9a-f]{24})\.([0-9a-f]{64})$/', $token, $m)
            || !hash_equals(self::sign($m[1] . '.' . $m[2]), $m[3])) {
            return 'token';
        }
        $age = self::now() - (int) $m[1];
        if ($age < self::minSeconds()) {
            return 'fast';
        }
        if ($age > self::maxSeconds()) {
            return 'expired';
        }
        if (self::challenge()) {
            $answer = $fields[self::TURNSTILE] ?? '';
            if (!is_string($answer) || $answer === '' || strlen($answer) > 2048 || !self::turnstile($answer, (string) $ip)) {
                return 'challenge';
            }
        }
        // a page that sends its form with JavaScript keeps its token: a person may correct a field and send it again
        $key = 'human-token:' . $m[2];
        if (Cache::store() !== 'off') {
            $uses = (int) Cache::get($key, 0);
            if ($uses >= self::USES) {
                return 'reused';
            }
            Cache::put($key, $uses + 1, self::maxSeconds() + 60);
        }
        return null;
    }

    /**
     * True the first time a value is seen in a scope within the window, false after: one email to an address per hour,
     * whichever form asked for it. Without a cache (CACHE_STORE=off) it is always true.
     */
    public static function once($scope, $value, $seconds = 3600)
    {
        if (Cache::store() === 'off') {
            return true;
        }
        $key = 'human-once:' . $scope . ':' . hash('sha256', strtolower(trim((string) $value)));
        if (Cache::has($key)) {
            return false;
        }
        Cache::put($key, 1, max(1, (int) $seconds));
        return true;
    }

    /**
     * Whether Turnstile is set up (both keys)
     */
    public static function challenge()
    {
        return self::siteKey() !== '' && self::secretKey() !== '';
    }

    /**
     * Asks Cloudflare whether the widget's answer is a person's
     */
    private static function turnstile($answer, $ip)
    {
        if (is_callable(self::$turnstileCheck)) {
            return (bool) call_user_func(self::$turnstileCheck, self::secretKey(), $answer, $ip);
        }
        if (!function_exists('curl_init')) {
            return false;
        }
        $curl = curl_init('https://challenges.cloudflare.com/turnstile/v0/siteverify');
        curl_setopt_array($curl, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query(array('secret' => self::secretKey(), 'response' => $answer) + ($ip !== '' ? array('remoteip' => $ip) : array())),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ));
        $body = curl_exec($curl);
        curl_close($curl);
        $result = is_string($body) ? json_decode($body, true) : null;
        return is_array($result) && ($result['success'] ?? false) === true;
    }

    private static function sign($payload)
    {
        $key = (string) getenv('APP_KEY');
        if ($key === '') {
            throw new \RuntimeException('Human: APP_KEY is not set (php caligrafer.php initialize writes it)');
        }
        return hash_hmac('sha256', 'human|' . $payload, $key);
    }

    private static function now()
    {
        return is_callable(self::$clock) ? (int) call_user_func(self::$clock) : time();
    }

    private static function minSeconds()
    {
        $value = getenv('HUMAN_MIN_SECONDS');
        return $value === false || $value === '' ? 3 : max(0, (int) $value);
    }

    private static function maxSeconds()
    {
        $value = getenv('HUMAN_MAX_SECONDS');
        return $value === false || $value === '' ? 7200 : max(60, (int) $value);
    }

    private static function siteKey()
    {
        return trim((string) getenv('TURNSTILE_SITE_KEY'));
    }

    private static function secretKey()
    {
        return trim((string) getenv('TURNSTILE_SECRET_KEY'));
    }

    private static function language()
    {
        return function_exists('locale') ? substr((string) locale(), 0, 2) : 'auto';
    }
}
