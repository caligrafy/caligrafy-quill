<?php

use Caligrafy\Client;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    public function testOneFunctionPerCapabilityWithItsInputs(): void
    {
        $code = Client::generate('/api/capabilities/');
        $this->assertStringContainsString("prefix: '/api/capabilities'", $code);
        $this->assertStringContainsString("export const qaEchoNote = (input = {}) => call('qa_echo_note', input)", $code);
        $this->assertStringContainsString('@param {{title: string, stars?: number, tag?: string, note?: string}} [input]', $code);
        $this->assertStringContainsString('Capability qa_purge_notes (destructive, notes:write)', $code);
        $this->assertStringContainsString('export class CapabilityError', $code);
        $this->assertStringNotContainsString('QaHelperService', $code);
    }

    public function testCamelCase(): void
    {
        $this->assertSame('createBook', Client::camel('create_book'));
        $this->assertSame('listBooks2', Client::camel('list_books2'));
    }

    public function testTheClientCallsTheRoutesOfTheFolderItIsServedFrom(): void
    {
        // an app in a folder (APP_ROOT, MAMP's localhost:8888/myapp) called /capabilities at the root of the site (2.43.2)
        $code = Client::generate('/capabilities');
        $this->assertStringContainsString("const settings = { baseUrl: root, prefix: '/capabilities'", $code);
        $node = trim((string) shell_exec('command -v node 2>/dev/null'));
        if ($node === '') {
            $this->markTestIncomplete('node is not installed: the root of the client was not run');
        }
        preg_match('/const root = (\(\(\) => \{.*?\n\}\)\(\))/s', $code, $m);
        $this->assertNotEmpty($m, 'the client computes its root');
        $roots = array();
        foreach (array('http://localhost:8888/myapp/public/js/capabilities.js?v=1', 'https://books.caligrafy.com/public/js/capabilities.js',
            'http://localhost/clients/acme/public/books/dist/assets/index-abc.js', 'file:///Users/me/app/public/js/capabilities.js',
            'http://localhost:5173/src/capabilities.js') as $url) {
            $roots[] = trim((string) shell_exec(escapeshellarg($node) . ' -e ' . escapeshellarg('console.log(' . str_replace('import.meta.url', json_encode($url), $m[1]) . ')')));
        }
        $this->assertSame(array('http://localhost:8888/myapp', '', 'http://localhost/clients/acme', '', ''), $roots);
    }
}
