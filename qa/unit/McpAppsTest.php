<?php

use Caligrafy\Context;
use Caligrafy\Mcp\Server;
use PHPUnit\Framework\TestCase;

// 2.43.0: MCP 2026-07-28 (stateless) next to the older versions, and the Snap cards in the chat (MCP Apps)
final class McpAppsTest extends TestCase
{
    private function server(array $scopes = ['notes:write'], array $options = []): Server
    {
        return new Server(new Context('mcp', null, ['id' => 1, 'scopes' => $scopes, 'user_id' => null]), 'qa', $options);
    }

    private function meta(bool $ui = true): array
    {
        return [
            'io.modelcontextprotocol/protocolVersion' => '2026-07-28',
            'io.modelcontextprotocol/clientInfo' => ['name' => 'qa', 'version' => '1'],
            'io.modelcontextprotocol/clientCapabilities' => $ui ? ['extensions' => ['io.modelcontextprotocol/ui' => ['mimeTypes' => ['text/html;profile=mcp-app']]]] : new stdClass(),
        ];
    }

    private function modern(Server $server, string $method, array $params = [], ?array $headers = null, bool $ui = true): ?array
    {
        $params['_meta'] = $this->meta($ui);
        return $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], $headers);
    }

    private function headers(string $method, ?string $name = null): array
    {
        return array_filter(['mcp-protocol-version' => '2026-07-28', 'mcp-method' => $method, 'mcp-name' => $name]);
    }

    public function testServerDiscover(): void
    {
        $server = $this->server();
        $result = $this->modern($server, 'server/discover', [], $this->headers('server/discover'))['result'];
        $this->assertSame('complete', $result['resultType']);
        $this->assertSame(Server::PROTOCOL_VERSIONS, $result['supportedVersions']);
        $this->assertSame('2026-07-28', $result['supportedVersions'][0]);
        $this->assertArrayHasKey('io.modelcontextprotocol/ui', $result['capabilities']['extensions']);
        $this->assertSame('qa', $result['_meta']['io.modelcontextprotocol/serverInfo']['name']);
        $this->assertSame(3600000, $result['ttlMs']);
        $this->assertSame('public', $result['cacheScope']);
        $this->assertSame(200, $server->status);
    }

    public function testStatelessToolsListAndCallNeedNoInitialize(): void
    {
        $server = $this->server();
        $list = $this->modern($server, 'tools/list', [], $this->headers('tools/list'))['result'];
        $this->assertSame('complete', $list['resultType']);
        $this->assertSame('private', $list['cacheScope']);
        $tools = array_column($list['tools'], null, 'name');
        $this->assertSame('ui://caligrafy/card', $tools['qa_list_notes']['_meta']['ui']['resourceUri']);
        $this->assertSame(['app'], $tools['caligrafy_card']['_meta']['ui']['visibility']);

        $call = $this->modern($server, 'tools/call', ['name' => 'qa_echo_note', 'arguments' => ['title' => 'Hi']], $this->headers('tools/call', 'qa_echo_note'))['result'];
        $this->assertSame('complete', $call['resultType']);
        $this->assertFalse($call['isError']);
        $this->assertSame('Hi', $call['structuredContent']->title);
        $this->assertSame('qa', $call['_meta']['io.modelcontextprotocol/serverInfo']['name']);
    }

    public function testAClientWithoutMcpAppsGetsNoCards(): void
    {
        $tools = array_column($this->modern($this->server(), 'tools/list', [], null, false)['result']['tools'], null, 'name');
        $this->assertArrayNotHasKey('_meta', $tools['qa_list_notes']);
        $this->assertArrayNotHasKey('caligrafy_card', $tools);
        $call = $this->modern($this->server(), 'tools/call', ['name' => 'qa_list_notes', 'arguments' => []], null, false)['result'];
        $this->assertArrayNotHasKey('caligrafy/card', $call['_meta']);
    }

    public function testRequiredMetaAndVersions(): void
    {
        $server = $this->server();
        $missing = $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'server/discover', 'params' => []]);
        $this->assertSame(Server::INVALID_PARAMS, $missing['error']['code']);
        $this->assertSame(400, $server->status);

        $old = $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => ['_meta' => ['io.modelcontextprotocol/protocolVersion' => '1999-01-01', 'io.modelcontextprotocol/clientCapabilities' => []]]]);
        $this->assertSame(Server::UNSUPPORTED_VERSION, $old['error']['code']);
        $this->assertSame('1999-01-01', $old['error']['data']['requested']);
        $this->assertContains('2026-07-28', $old['error']['data']['supported']);
        $this->assertSame(400, $server->status);

        $noCapabilities = $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => ['_meta' => ['io.modelcontextprotocol/protocolVersion' => '2026-07-28']]]);
        $this->assertSame(Server::INVALID_PARAMS, $noCapabilities['error']['code']);

        // methods of the old era only
        foreach (['ping', 'initialize'] as $method) {
            $this->assertSame(Server::METHOD_NOT_FOUND, $this->modern($server, $method)['error']['code']);
            $this->assertSame(404, $server->status);
        }
    }

    public function testHeadersMustMatchTheBody(): void
    {
        $server = $this->server();
        $this->assertSame(Server::HEADER_MISMATCH, $this->modern($server, 'tools/list', [], $this->headers('tools/call'))['error']['code']);
        $this->assertSame(400, $server->status);
        $this->assertSame(Server::HEADER_MISMATCH, $this->modern($server, 'tools/list', [], ['mcp-method' => 'tools/list'])['error']['code']);
        $this->assertSame(Server::HEADER_MISMATCH, $this->modern($server, 'tools/call', ['name' => 'qa_echo_note', 'arguments' => ['title' => 'x']], $this->headers('tools/call', 'qa_list_notes'))['error']['code']);
        $this->assertSame(Server::HEADER_MISMATCH, $this->modern($server, 'tools/call', ['name' => 'qa_echo_note', 'arguments' => ['title' => 'x']], $this->headers('tools/call'))['error']['code']);
        // a value sent as base64 (non-ASCII) is decoded before comparing
        $this->assertArrayHasKey('result', $this->modern($server, 'tools/call', ['name' => 'qa_echo_note', 'arguments' => ['title' => 'x']],
            ['MCP-Protocol-Version' => '2026-07-28', 'Mcp-Method' => 'tools/call', 'Mcp-Name' => '=?base64?' . base64_encode('qa_echo_note') . '?=']));
        // stdio has no headers to check
        $this->assertArrayHasKey('result', $this->modern($server, 'tools/list'));
    }

    public function testTheCardView(): void
    {
        $server = $this->server();
        $resources = $this->modern($server, 'resources/list')['result']['resources'];
        $this->assertSame('ui://caligrafy/card', $resources[0]['uri']);
        $this->assertSame('text/html;profile=mcp-app', $resources[0]['mimeType']);

        $read = $this->modern($server, 'resources/read', ['uri' => 'ui://caligrafy/card'], $this->headers('resources/read', 'ui://caligrafy/card'))['result'];
        $content = $read['contents'][0];
        $this->assertSame('text/html;profile=mcp-app', $content['mimeType']);
        $this->assertStringStartsWith('<!doctype html>', $content['text']);
        $this->assertStringContainsString('ui/initialize', $content['text']);
        $this->assertSame([], $content['_meta']['ui']['csp']['connectDomains']);
        // nothing loaded from elsewhere: the chat's security rules allow it as it is
        $this->assertDoesNotMatchRegularExpression('/<(script|link)[^>]+(src|href)=/i', $content['text']);

        $missing = $this->modern($server, 'resources/read', ['uri' => 'ui://other']);
        $this->assertSame(Server::INVALID_PARAMS, $missing['error']['code']);
        // the old era's code for a missing resource
        $legacy = $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'resources/read', 'params' => ['uri' => 'ui://other']]);
        $this->assertSame(Server::RESOURCE_NOT_FOUND, $legacy['error']['code']);
        $this->assertSame('ui://caligrafy/card', $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'resources/read', 'params' => ['uri' => 'ui://caligrafy/card']])['result']['contents'][0]['uri']);
    }

    public function testAnAnswerCarriesItsCardWithoutTheAppsOwnLook(): void
    {
        $list = $this->modern($this->server(), 'tools/call', ['name' => 'qa_list_notes', 'arguments' => []])['result'];
        $card = $list['_meta']['caligrafy/card'];
        $this->assertSame('show', $card['family']);
        $this->assertSame('list', $card['type']);
        $this->assertSame('qa_list_notes', $card['capability']);
        $this->assertCount(2, $card['rows']);
        $this->assertNull($card['html']);
        $this->assertNull($card['embed']);
        // the agent still reads the same text and data
        $this->assertSame([['title' => 'one'], ['title' => 'two']], $list['structuredContent']->result);
    }

    public function testARefusedInputComesBackAsItsForm(): void
    {
        $result = $this->modern($this->server(), 'tools/call', ['name' => 'qa_echo_note', 'arguments' => ['stars' => 9]])['result'];
        $this->assertTrue($result['isError']);
        $card = $result['_meta']['caligrafy/card'];
        $this->assertSame('ask', $card['family']);
        $this->assertSame('form', $card['type']);
        $fields = array_column($card['fields'], null, 'name');
        $this->assertSame('needed', $fields['title']['state']);
        $this->assertArrayHasKey('title', (array) $card['errors']);
    }

    public function testTheCardToolOpensAFormOnlyForWhatTheTokenMayCall(): void
    {
        $ok = $this->modern($this->server(), 'tools/call', ['name' => 'caligrafy_card', 'arguments' => ['capability' => 'qa_echo_note', 'values' => ['title' => 'Hi']]])['result'];
        $this->assertFalse($ok['isError']);
        $card = $ok['_meta']['caligrafy/card'];
        $this->assertSame('qa_echo_note', $card['capability']);
        $this->assertSame('Hi', array_column($card['fields'], null, 'name')['title']['value']);

        $hidden = $this->modern($this->server(['notes:read']), 'tools/call', ['name' => 'caligrafy_card', 'arguments' => ['capability' => 'qa_echo_note']]);
        $this->assertSame(Server::INVALID_PARAMS, $hidden['error']['code']);
    }

    public function testCardsCanBeTurnedOff(): void
    {
        $server = $this->server(['notes:write'], ['cards' => false]);
        $tools = array_column($this->modern($server, 'tools/list')['result']['tools'], null, 'name');
        $this->assertArrayNotHasKey('_meta', $tools['qa_list_notes']);
        $this->assertArrayNotHasKey('caligrafy_card', $tools);
        $this->assertSame([], $this->modern($server, 'resources/list')['result']['resources']);
        $this->assertArrayNotHasKey('extensions', $this->modern($server, 'server/discover')['result']['capabilities']);
        $call = $this->modern($server, 'tools/call', ['name' => 'qa_list_notes', 'arguments' => []])['result'];
        $this->assertArrayNotHasKey('caligrafy/card', $call['_meta']);
        $this->assertSame(Server::INVALID_PARAMS, $this->modern($server, 'tools/call', ['name' => 'caligrafy_card', 'arguments' => ['capability' => 'qa_list_notes']])['error']['code']);
    }

    public function testACapabilityCanKeepItsCardOutOfTheChat(): void
    {
        $capability = new \Caligrafy\Capability(name: 'qa_private_card', card: false);
        $this->assertFalse($capability->card);
        $this->assertTrue((new \Caligrafy\Capability(name: 'qa_public_card'))->card);
    }

    public function testTheOldEraStillWorksAsBefore(): void
    {
        $server = $this->server();
        $init = $server->handle(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-11-25', 'capabilities' => []]])['result'];
        $this->assertSame('2025-11-25', $init['protocolVersion']);
        $this->assertArrayNotHasKey('resultType', $init);
        $list = $server->handle(['jsonrpc' => '2.0', 'id' => 2, 'method' => 'tools/list'])['result'];
        $this->assertArrayNotHasKey('resultType', $list);
        $this->assertArrayNotHasKey('ttlMs', $list);
        // old hosts that show MCP Apps see the cards too (hosts that do not ignore _meta)
        $this->assertSame('ui://caligrafy/card', array_column($list['tools'], null, 'name')['qa_list_notes']['_meta']['ui']['resourceUri']);
        $this->assertEquals(new stdClass(), $server->handle(['jsonrpc' => '2.0', 'id' => 3, 'method' => 'ping'])['result']);
    }
}
