<?php

use Caligrafy\Mcp\OAuth;
use Caligrafy\Route;
use PHPUnit\Framework\TestCase;

/**
 * AI agents that connect with a person's sign-in (2.43.0, Route::mcp, Mcp\OAuth) without a web server or a database:
 * the options, the addresses an agent may be sent back to, the discovery documents, and the posts that skip the
 * session's CSRF check. The whole flow runs in qa/tests/http_tests.php
 */
final class McpOAuthTest extends TestCase
{
    private $home;

    protected function setUp(): void
    {
        $this->home = $_SESSION['home'] ?? null;
        $_SESSION['home'] = 'https://books.example.com/';
        Route::reset();
    }

    protected function tearDown(): void
    {
        $_SESSION['home'] = $this->home;
        Route::reset();
    }

    public function testTheOptionsAreChecked(): void
    {
        $o = OAuth::options([]);
        $this->assertSame(['*'], $o['scopes']);
        $this->assertSame(90, $o['days']);
        $this->assertSame('/oauth', $o['prefix']);
        $this->assertNull($o['view']);
        $this->assertSame('Auth/agent', OAuth::options(['view' => '/Auth/agent/'])['view']);
        foreach ([['days' => 0], ['days' => 401], ['scopes' => ['not a scope']], ['prefix' => '/'], ['view' => '../secret'], ['view' => 'Auth/agent.pug']] as $bad) {
            try {
                OAuth::options($bad);
                $this->fail('refused: ' . json_encode($bad));
            } catch (InvalidArgumentException $e) {
                $this->assertStringStartsWith('Route::mcp', $e->getMessage());
            }
        }
    }

    public function testAnAgentIsSentBackOnlyToSafeAddresses(): void
    {
        foreach (['https://claude.ai/api/mcp/auth_callback', 'https://chatgpt.com/connector_platform_oauth_redirect', 'http://127.0.0.1:33418/callback',
                  'http://localhost/cb', 'cursor://anysphere.cursor-retrieval/oauth/callback', 'vscode://vscode.github-authentication/did-authenticate'] as $good) {
            $this->assertTrue(OAuth::validRedirect($good), $good);
        }
        foreach (['', 'javascript:alert(1)', 'data:text/html,x', 'file:///etc/passwd', 'http://evil.example/cb', 'https://agent.example/cb#x',
                  'https://user:pass@agent.example/cb', 'https:///nohost', "https://agent.example/\ncb", 'https://' . str_repeat('a', 500) . '.example', 'noscheme', null] as $bad) {
            $this->assertFalse(OAuth::validRedirect($bad), var_export($bad, true));
        }
    }

    public function testRouteMcpRegistersTheSignInAndItsDocuments(): void
    {
        Route::mcp('/mcp');
        $this->assertNotNull(OAuth::$options, 'on by default');
        foreach ([['GET', '/.well-known/oauth-protected-resource/mcp'], ['GET', '/.well-known/oauth-protected-resource'], ['GET', '/.well-known/oauth-authorization-server'],
                  ['POST', '/oauth/register'], ['GET', '/oauth/authorize'], ['POST', '/oauth/authorize'], ['POST', '/oauth/token']] as [$method, $path]) {
            $this->assertNotNull(Route::handler($method, $path), "$method $path");
        }
        $this->assertSame('https://books.example.com/.well-known/oauth-protected-resource/mcp', OAuth::resourceMetadataUrl('/mcp'));
        $meta = OAuth::resourceMetadata('mcp');
        $this->assertSame('https://books.example.com/mcp', $meta['resource']);
        $this->assertSame(['https://books.example.com'], $meta['authorization_servers']);
        $as = OAuth::metadata();
        $this->assertSame('https://books.example.com', $as['issuer']);
        $this->assertSame('https://books.example.com/oauth/token', $as['token_endpoint']);
        $this->assertSame(['S256'], $as['code_challenge_methods_supported']);
        $this->assertSame(['authorization_code'], $as['grant_types_supported']);
    }

    public function testTheSignInCanBeLeftOutOrConfigured(): void
    {
        Route::mcp('/mcp', ['oauth' => false]);
        $this->assertNull(OAuth::$options, "'oauth' => false: tokens only");
        $this->assertNull(Route::handler('POST', '/oauth/token'));
        Route::reset();
        Route::mcp('/agents', ['oauth' => ['scopes' => ['books:read'], 'days' => 7, 'prefix' => '/connect']]);
        $this->assertSame(['books:read'], OAuth::$options['scopes']);
        $this->assertNotNull(Route::handler('POST', '/connect/token'));
        $this->assertNotNull(Route::handler('GET', '/.well-known/oauth-protected-resource/agents'));
        $this->assertSame('https://books.example.com/connect/authorize', OAuth::metadata()['authorization_endpoint']);
    }

    public function testOnlyTheAgentsOwnPostsSkipTheCsrfCheck(): void
    {
        $this->assertFalse(OAuth::isAgentPost('oauth/token'), 'nothing registered');
        Route::mcp('/mcp');
        $this->assertTrue(OAuth::isAgentPost('oauth/token'));
        $this->assertTrue(OAuth::isAgentPost('/oauth/register/'));
        $this->assertFalse(OAuth::isAgentPost('oauth/authorize'), 'the consent form keeps its CSRF token');
        $this->assertFalse(OAuth::isAgentPost('books'));
    }

    public function testTheAnswerGoesBackWithItsIssuer(): void
    {
        $this->assertSame('https://agent.example/cb?code=abc&state=s%201&iss=https%3A%2F%2Fbooks.example.com', OAuth::back('https://agent.example/cb', ['code' => 'abc', 'state' => 's 1']));
        $this->assertSame('https://agent.example/cb?x=1&error=access_denied&iss=https%3A%2F%2Fbooks.example.com', OAuth::back('https://agent.example/cb?x=1', ['error' => 'access_denied']));
    }
}
