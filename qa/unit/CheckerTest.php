<?php

use Caligrafy\Checker;
use PHPUnit\Framework\TestCase;

/**
 * php caligrafer.php check: the framework's rules in a project's own code, read without running it. Each rule finds
 * its mistake, leaves the right way alone, and names its gotcha
 */
final class CheckerTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/quill-check-' . bin2hex(random_bytes(4));
        foreach (['application/models/Books', 'application/services/Books', 'application/views/Books', 'application/controllers/Shop', 'application/config/routing', 'public/shop/src'] as $folder) {
            mkdir("$this->dir/$folder", 0755, true);
        }
        file_put_contents("$this->dir/application/models/Books/Book.php", "<?php\nuse Caligrafy\\Model;\nclass Book extends Model { public \$table = 'books'; }\n");
    }

    protected function tearDown(): void
    {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($this->dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        rmdir($this->dir);
    }

    private function write(string $file, string $text): void
    {
        file_put_contents("$this->dir/$file", $text);
    }

    /** rule => [lines] of the findings */
    private function found(?array $only = null, array $paths = []): array
    {
        $out = [];
        foreach ((new Checker($this->dir, $only, $paths))->run() as $f) {
            $out[$f['rule']][] = $f['file'] . ':' . $f['line'];
        }
        ksort($out);
        return $out;
    }

    private function capability(string $attribute, string $body): string
    {
        return "<?php\nuse Caligrafy\\Service; use Caligrafy\\Capability; use Caligrafy\\Context; use Caligrafy\\Database;\n"
            . "#[Capability($attribute)]\nclass Search extends Service\n{\n    public \$rules = array('q' => 'required', 'page' => 'integer');\n"
            . "    public function handle(array \$input, Context \$context)\n    {\n$body\n    }\n}\n";
    }

    public function testACleanProjectHasNoFinding(): void
    {
        $this->write('application/services/Books/ListBooks.php', $this->capability("name: 'list_books', description: 'Lists the books', scope: 'books:read', readOnly: true, public: true",
            "        \$rows = Database::execute('SELECT * FROM books WHERE title LIKE ?', ['%' . \$input['q'] . '%']);\n"
            . "        \$this->view = 'x'; \$context->userId();\n"
            . "        return Book::where('title', \$input['q'])->with('author')->paginate(20, \$input['page'] ?? 1);"));
        $this->write('application/views/Books/index.pug', "extends ../default/master/site\nblock content\n  a(href='/books/' . \$book['id']) Book\n  p= \$count + 1\n  +card('x')\n  script.\n    const a = 'x' + y;\n  | Price + 'quote'\n");
        $this->write('application/config/routing/web.php', "<?php\nRoute::page('/books', 'Books/index', ['data' => ['books' => 'list_books']]);\nRoute::auth(['human' => true]);\n// Book::find(1) in a comment\n");
        $this->assertSame([], $this->found());
    }

    public function testRequestDataInSqlIsAnError(): void
    {
        $this->write('application/services/Books/Search.php', $this->capability("name: 'search', description: 'Searches', scope: 'books:read', readOnly: true",
            "        \$a = Database::execute(\"SELECT * FROM books WHERE title = '\" . \$input['q'] . \"'\");\n"
            . "        \$b = (new Book())->all(['condition' => \"WHERE title = '{\$input['q']}'\"]);\n"
            . "        return Database::execute('SELECT * FROM ' . \$table . ' WHERE id = ?', [\$input['q']]);"));
        $found = (new Checker($this->dir, ['sql-from-request']))->run();
        $this->assertSame(['application/services/Books/Search.php:9', 'application/services/Books/Search.php:10'], array_map(fn ($f) => $f['file'] . ':' . $f['line'], $found));
        $this->assertSame('G2', $found[0]['gotcha']);
        $this->assertSame('error', $found[0]['level']);
        $this->assertStringContainsString('?', $found[0]['fix']);
    }

    public function testACapabilityThatRendersOrReadsTheSessionIsAnErrorUnlessWebOnly(): void
    {
        $body = "        echo 'x';\n        \$s = \$_SESSION['a'];\n        redirect('/');\n        return view('Books/index');";
        $this->write('application/services/Books/Search.php', $this->capability("name: 'search', description: 'Searches', scope: 'books:read', readOnly: true", $body));
        $this->assertSame(['service-renders' => ['application/services/Books/Search.php:9', 'application/services/Books/Search.php:10', 'application/services/Books/Search.php:11', 'application/services/Books/Search.php:12']],
            $this->found(['service-renders']));
        $this->write('application/services/Books/Search.php', $this->capability("name: 'search', description: 'Searches', webOnly: true", $body));
        $this->assertSame([], $this->found(['service-renders']));
    }

    public function testAQueryPerRowAndPaginateWithoutAPageAreWarnings(): void
    {
        $this->write('application/services/Books/Search.php', $this->capability("name: 'search', description: 'Searches', scope: 'books:read', readOnly: true",
            "        \$rows = Book::where('title', \$input['q'])->get();\n        foreach (\$rows as \$row) {\n            \$row['x'] = Book::find(\$row['id']);\n        }\n"
            . "        \$ok = Book::query()->input(\$input)->paginate(20);\n        return Book::query()->paginate(20);"));
        $found = (new Checker($this->dir))->run();
        $this->assertSame([['query-in-loop', 'warn', 11], ['paginate-without-page', 'warn', 14]], array_map(fn ($f) => [$f['rule'], $f['level'], $f['line']], $found));
    }

    public function testModelsOutsideCapabilitiesAndOwnControllers(): void
    {
        $this->write('application/config/routing/web.php', "<?php\nRoute::get('/x', function () { return Book::find(1); });\n");
        $this->write('application/views/Books/index.pug', "block content\n  - \$books = Book::where('id', 1)->get()\n");
        $this->write('application/controllers/Shop/ShopController.php', "<?php\nclass ShopController { public function index() { return new Book(); } }\n");
        $found = (new Checker($this->dir))->run();
        $this->assertSame([
            ['model-outside-capability', 'error', 'application/config/routing/web.php'],
            ['model-outside-capability', 'error', 'application/views/Books/index.pug'],
            ['new-controller', 'warn', 'application/controllers/Shop/ShopController.php'],
            ['model-outside-capability', 'warn', 'application/controllers/Shop/ShopController.php'],
        ], array_map(fn ($f) => [$f['rule'], $f['level'], $f['file']], $found));
    }

    public function testAPublicFormThatSendsEmailNeedsHuman(): void
    {
        $this->write('application/services/Books/Invite.php', $this->capability("name: 'invite', description: 'Invites', public: true", "        sendMail(\$input['q'], 'Hi', 'Body');\n        return true;"));
        $this->write('application/config/routing/web.php', "<?php\nRoute::auth();\nRoute::auth(['register' => false]);\n");
        $this->assertSame(['human-missing' => ['application/config/routing/web.php:2', 'application/services/Books/Invite.php:3']], $this->found());
        $this->write('application/services/Books/Invite.php', $this->capability("name: 'invite', description: 'Invites', public: true, human: true", "        sendMail(\$input['q'], 'Hi', 'Body');\n        return true;"));
        $this->write('application/config/routing/web.php', "<?php\nRoute::auth(['human' => true]);\n");
        $this->assertSame([], $this->found());
    }

    public function testPugPlusLayoutsWithoutTheImportMapAndKeysInClients(): void
    {
        $this->write('application/views/Books/index.pug', "block content\n  a(href='/books/' + \$id) Book\n  p= 'Hello ' + \$name\n  script(type='module' src='/js/books.js')\n");
        $this->write('application/views/Books/layout.pug', "doctype html\nhtml\n  head\n    title Books\n");
        $this->write('public/shop/.env', "VITE_API_KEY=abc\nVITE_TITLE=Shop\n");
        $this->write('public/shop/src/main.js', "fetch(u, {headers: {Authorization: 'Bearer ' + env.apiKey}});\n");
        $this->assertSame([
            'importmap-missing' => ['application/views/Books/layout.pug:1'],
            'pug-plus' => ['application/views/Books/index.pug:2', 'application/views/Books/index.pug:3'],
            'secret-in-client' => ['public/shop/.env:1', 'public/shop/src/main.js:1'],
        ], $this->found());
        $this->write('application/views/Books/layout.pug', "doctype html\nhtml\n  head\n    != importmap()\n");
        $this->assertSame([], $this->found(['importmap-missing']));
    }

    public function testACastInsideAPugAttributeIsAnError(): void
    {
        // Phug ends the attribute list at the cast: the view fails with "unexpected token )" (G211, 2.43.2); a cast inside a call
        // or parentheses of its own compiles, so it is not reported (2.43.3)
        $this->write('application/views/Books/form.pug', "block content\n  input(type='radio', checked=\$a === (string) \$b)\n  a(href=url('/books'), data-n=(int) \$n) Books\n  - \$c = (string) \$b\n  p= (int) \$n\n  p #{(string) \$b}\n  input(checked=\$a === strval(\$b), title='(string) in a text')\n  a(href='/x') a (string) in the text\n  input(value=number_format((int) \$p / 100, 2, '.', ''), selected=((int) \$n === 1))\n  input(value=substr(trim((string) (\$q ?? '')), 0, 80))\n");
        $this->assertSame(['pug-cast' => ['application/views/Books/form.pug:2', 'application/views/Books/form.pug:3']], $this->found(['pug-cast']));
    }

    public function testALayoutOfItsOwnLinksTheManifestOrIncludesMetadata(): void
    {
        @mkdir("$this->dir/public", 0777, true);
        @mkdir("$this->dir/application/views/Game", 0777, true);
        $this->write('application/views/Game/master.pug', "doctype html\nhtml\n  head\n    title Game\n");
        $this->write('application/views/Game/home.pug', "extends master\nblock content\n  p Hi\n");
        $this->assertSame([], $this->found(['manifest-missing']), 'no manifest in the project: nothing to link');
        $this->write('public/manifest.webmanifest', '{"name": "Game"}');
        $this->assertSame(['manifest-missing' => ['application/views/Game/master.pug:1']], $this->found(['manifest-missing']));
        foreach (["    != manifest_link()\n", "    include ../default/modules/metadata\n", "    link(rel='manifest', href='/public/manifest.webmanifest')\n", "    include head\n"] as $line) {
            $this->write('application/views/Game/head.pug', "!= manifest_link()\n");
            $this->write('application/views/Game/master.pug', "doctype html\nhtml\n  head\n" . $line . "    title Game\n");
            $this->assertSame([], $this->found(['manifest-missing']), trim($line));
        }
    }

    public function testSyntaxErrorsPathsAndTheTemplateAreHandled(): void
    {
        $this->write('application/services/Books/Broken.php', "<?php\nclass Broken {\n");
        $this->write('application/config/routing/web.php', "<?php\nRoute::get('/x', function () { return Book::find(1); });\n");
        $this->assertSame(['php-syntax' => ['application/services/Books/Broken.php:3']], $this->found(null, ['application/services']));
        // a file byte for byte the framework's template is the release's, not the project's
        mkdir("$this->dir/framework/settings/application/config/routing", 0755, true);
        copy("$this->dir/application/config/routing/web.php", "$this->dir/framework/settings/application/config/routing/web.php");
        $this->assertArrayNotHasKey('model-outside-capability', $this->found());
    }

    public function testEveryRuleNamesAGotchaThatExists(): void
    {
        $gotchas = file_get_contents(dirname(__DIR__, 2) . '/claude-plugin/skills/caligrafy/reference/gotchas.md');
        foreach (Checker::RULES as $rule => [$level, $gotcha, $doc, $title]) {
            $this->assertContains($level, ['error', 'warn'], $rule);
            if ($gotcha !== '') $this->assertMatchesRegularExpression('/^\*\*' . $gotcha . '[ .(]/m', $gotchas, "$rule names $gotcha");
        }
    }
}
