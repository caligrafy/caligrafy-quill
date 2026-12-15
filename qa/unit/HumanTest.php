<?php

use Caligrafy\Cache;
use Caligrafy\Capabilities;
use Caligrafy\ClassMap;
use Caligrafy\Context;
use Caligrafy\Human;
use Caligrafy\ServiceError;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * Human (2.36.0): the public forms that send email or create accounts answer a visitor only when a person sent them
 * from a page of the site (a signed token at least a few seconds old, used once, an empty trap field, Turnstile when
 * it is set up). Signed-in people, tokens and the command line are never asked.
 */
final class HumanTest extends TestCase
{
    private $before = array();
    private int $now = 1800000000;

    protected function setUp(): void
    {
        foreach (array('APP_KEY', 'CACHE_STORE', 'HUMAN_MIN_SECONDS', 'HUMAN_MAX_SECONDS', 'TURNSTILE_SITE_KEY', 'TURNSTILE_SECRET_KEY') as $name) {
            $this->before[$name] = getenv($name);
            putenv($name);
        }
        putenv('APP_KEY=human-test-key');
        putenv('CACHE_STORE=file');
        Cache::flush();
        Human::$clock = fn () => $this->now;
        Human::$turnstileCheck = null;
    }

    protected function tearDown(): void
    {
        Cache::flush();
        Human::$clock = null;
        Human::$turnstileCheck = null;
        foreach ($this->before as $name => $value) {
            $value === false ? putenv($name) : putenv("$name=$value");
        }
    }

    private function form(int $age = 10): array
    {
        return array(Human::TOKEN => Human::token($this->now - $age), Human::TRAP => '');
    }

    public function testAFormAPersonSentPassesAFewTimes(): void
    {
        $fields = $this->form();
        for ($i = 0; $i < Human::USES; $i++) {
            $this->assertNull(Human::problem($fields), 'a person may send the form again after a correction');
        }
        $this->assertSame('reused', Human::problem($fields), 'then the page must be loaded again');
    }

    public function testEachWayAProgramGivesItselfAway(): void
    {
        $this->assertSame('token', Human::problem(array()), 'no token: posted without the page');
        $this->assertSame('trap', Human::problem(array(Human::TRAP => 'https://spam.example') + $this->form()));
        $this->assertSame('trap', Human::problem(array(Human::TRAP => array('x')) + $this->form()));
        $this->assertSame('fast', Human::problem($this->form(1)), 'nobody types an email in a second');
        $this->assertSame('expired', Human::problem($this->form(7300)));
        $forged = $this->form();
        $forged[Human::TOKEN] = substr($forged[Human::TOKEN], 0, -1) . (substr($forged[Human::TOKEN], -1) === 'a' ? 'b' : 'a');
        $this->assertSame('token', Human::problem($forged), 'a token not signed with APP_KEY');
        $elsewhere = $this->form();
        putenv('APP_KEY=another-key');
        $this->assertSame('token', Human::problem($elsewhere), 'a token signed with another APP_KEY');
    }

    public function testTheTimesCanBeChanged(): void
    {
        putenv('HUMAN_MIN_SECONDS=0');
        $this->assertNull(Human::problem($this->form(0)));
        putenv('HUMAN_MAX_SECONDS=600');
        $this->assertSame('expired', Human::problem($this->form(700)));
    }

    public function testTurnstileIsAskedOnlyWhenBothKeysAreSet(): void
    {
        putenv('TURNSTILE_SECRET_KEY=secret');
        $this->assertNull(Human::problem($this->form()), 'a secret without a site key: no widget, so no answer to ask for');
        $this->assertStringNotContainsString('cf-turnstile', Human::fields());

        putenv('TURNSTILE_SITE_KEY=site-key');
        $this->assertStringContainsString("data-sitekey='site-key'", Human::fields());
        $asked = array();
        Human::$turnstileCheck = function ($secret, $answer, $ip) use (&$asked) { $asked[] = array($secret, $answer, $ip); return $answer === 'human'; };
        $this->assertSame('challenge', Human::problem($this->form()), 'no answer from the widget');
        $this->assertSame('challenge', Human::problem($this->form() + array(Human::TURNSTILE => 'robot'), '203.0.113.7'));
        $this->assertNull(Human::problem($this->form() + array(Human::TURNSTILE => 'human'), '203.0.113.7'));
        $this->assertSame(array('secret', 'human', '203.0.113.7'), end($asked));
    }

    public function testTheFieldsHideTheTrapFromPeople(): void
    {
        $html = Human::fields();
        $this->assertMatchesRegularExpression("/name='_human' value='\\d+\\.[0-9a-f]{24}\\.[0-9a-f]{64}'/", $html);
        $this->assertStringContainsString("name='cq_website'", $html);
        $this->assertStringContainsString("aria-hidden='true'", $html);
        $this->assertStringContainsString("tabindex='-1'", $html);
        $this->assertStringContainsString('left:-10000px', $html);
        $private = new ReflectionProperty(Caligrafy\HttpCache::class, 'private');
        $this->assertTrue($private->getValue(), 'a page with a token is never kept by a shared cache');
        Caligrafy\HttpCache::reset();
    }

    public function testOnceLetsOneEmailGoToAnAddressPerWindow(): void
    {
        $this->assertTrue(Human::once('reset-mail', 'Someone@Example.com', 3600));
        $this->assertFalse(Human::once('reset-mail', ' someone@example.com', 3600), 'the same address, written another way');
        $this->assertTrue(Human::once('account-mail', 'someone@example.com', 3600), 'another scope');
        putenv('CACHE_STORE=off');
        $this->assertTrue(Human::once('reset-mail', 'someone@example.com', 3600), 'no cache: never refuses');
    }

    public function testRestInputLeavesTheFieldsToTheContext(): void
    {
        $this->assertSame(array('email' => 'a@b.c'), Human::strip(array('email' => 'a@b.c', Human::TOKEN => 't', Human::TRAP => '', Human::TURNSTILE => 'x')));
        $this->assertSame(array(Human::TOKEN => 't'), Human::pick(array('email' => 'a@b.c', Human::TOKEN => 't')));
    }

    #[RunInSeparateProcess]
    public function testACapabilityDeclaredHumanAsksVisitorsOnly(): void
    {
        $dir = sys_get_temp_dir() . '/caligrafy-human-' . getmypid() . '-' . mt_rand();
        $suffix = 'G' . mt_rand();
        mkdir("$dir/application/services/Lists", 0777, true);
        define('APP_PATH', "$dir/application/");
        file_put_contents("$dir/application/services/Lists/JoinList.php", "<?php\nuse Caligrafy\\Capability;\nuse Caligrafy\\Context;\nuse Caligrafy\\Service;\n\n"
            . "#[Capability(name: 'human_join_list', description: 'Joins the list', scope: 'lists:write', public: true, human: true)]\n"
            . "class JoinList$suffix extends Service\n{\n    public \$rules = array('email' => 'required|valid_email');\n"
            . "    public function handle(array \$input, Context \$context) { return array('joined' => \$input['email']); }\n}\n");
        Capabilities::reset();
        ClassMap::register(array(APP_PATH));
        try {
            $this->assertTrue(Capabilities::get('human_join_list')['capability']->human);

            $visitor = Context::guest('web');
            try {
                Capabilities::call('human_join_list', array('email' => 'bot@example.com'), $visitor);
                $this->fail('a visitor without the fields of the page is refused');
            } catch (ServiceError $e) {
                $this->assertSame('invalid', $e->kind);
                $this->assertSame(Human::message(), $e->getMessage());
            }
            foreach (array('rest', 'mcp') as $channel) {
                $this->assertRefusedOver($channel);
            }

            $visitor->human = $this->form();
            $this->assertSame(array('joined' => 'someone@example.com'), Capabilities::call('human_join_list', array('email' => 'someone@example.com'), $visitor));

            $this->assertSame(array('joined' => 'cli@example.com'), Capabilities::call('human_join_list', array('email' => 'cli@example.com'), Context::cli()), 'the command line is not asked');
            $token = Context::forToken(array('id' => 1, 'name' => 'agent', 'scopes' => array('*'), 'user_id' => null), 'rest');
            $this->assertSame(array('joined' => 'agent@example.com'), Capabilities::call('human_join_list', array('email' => 'agent@example.com'), $token), 'a token is not asked');
        } finally {
            @unlink("$dir/application/services/Lists/JoinList.php");
            @rmdir("$dir/application/services/Lists"); @rmdir("$dir/application/services"); @rmdir("$dir/application"); @rmdir($dir);
        }
    }

    private function assertRefusedOver(string $channel): void
    {
        try {
            Capabilities::call('human_join_list', array('email' => 'bot@example.com'), Context::guest($channel));
            $this->fail("a $channel visitor has no page, so it is refused");
        } catch (ServiceError $e) {
            $this->assertSame('invalid', $e->kind);
        }
    }

    public function testHumanAndCacheDoNotGoTogether(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Caligrafy\Capability(name: 'x_list', readOnly: true, public: true, cache: 30, human: true);
    }
}
