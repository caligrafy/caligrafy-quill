<?php

use Caligrafy\Async\Answers;
use PHPUnit\Framework\TestCase;

/**
 * Which requests may get a public answer kept by the async server, and which answers it may keep (2.38.0); the server
 * itself is tested by qa/tests/leak_tests.php
 */
final class AnswersTest extends TestCase
{
    const HEADERS = array('host' => 'example.com', 'accept' => 'text/html,*/*', 'user-agent' => 'Browser of Ann', 'accept-language' => 'ar', 'x-forwarded-for' => '203.0.113.9');

    public function testAnOrdinaryVisitHasAKeyWithoutTheVisitor(): void
    {
        $key = Answers::keyOf('GET', '/books?page=2', self::HEADERS);
        $this->assertIsString($key);
        $this->assertSame($key, Answers::keyOf('GET', '/books?page=2', array('user-agent' => 'Other', 'accept-language' => 'fr') + self::HEADERS));
        foreach (array('Ann', '203.0.113.9', "ar\n") as $mine) {
            $this->assertStringNotContainsString($mine, $key . Answers::question($key));
        }
        $this->assertStringStartsWith("GET /books?page=2 HTTP/1.1\r\nHost: example.com\r\n", Answers::question($key));
    }

    public function testEverythingPersonalOrUnusualHasNone(): void
    {
        foreach (array_merge(Answers::PERSONAL, array('cache-control', 'pragma')) as $name) {
            $this->assertNull(Answers::keyOf('GET', '/books', array($name => 'x') + self::HEADERS), $name);
            $this->assertNull(Answers::keyOf('GET', '/books', array($name => '') + self::HEADERS), "an empty $name");
        }
        foreach (array('POST', 'HEAD', 'get', 'OPTIONS') as $method) {
            $this->assertNull(Answers::keyOf($method, '/books', self::HEADERS), $method);
        }
        foreach (array('//books', 'http://example.com/books', '/bo oks', "/books\r\nX: y", "/books\n", '/books#a', '', '*', '/' . str_repeat('a', 3000)) as $uri) {
            $this->assertNull(Answers::keyOf('GET', $uri, self::HEADERS), json_encode(substr($uri, 0, 30)));
        }
        foreach (array("a\r\nCookie: x", 'a b', '', 'a/b') as $host) {
            $this->assertNull(Answers::keyOf('GET', '/books', array('host' => $host) + self::HEADERS), json_encode($host));
        }
        $this->assertNull(Answers::keyOf('GET', '/books', array('x-forwarded-proto' => "https\nx") + self::HEADERS));
        $this->assertNull(Answers::keyOf('GET', '/books', self::HEADERS, '1.0'));
    }

    public function testWhatChangesTheAnswerChangesTheKey(): void
    {
        $key = Answers::keyOf('GET', '/books', self::HEADERS);
        foreach (array(array('host' => 'other.com'), array('x-forwarded-proto' => 'https'), array('x-forwarded-host' => 'other.com'), array('x-forwarded-port' => '8443'), array('accept' => 'application/json'), array('accept-encoding' => 'br, gzip')) as $other) {
            $this->assertNotSame($key, Answers::keyOf('GET', '/books', $other + self::HEADERS), json_encode($other));
        }
        foreach (array('/books?', '/books/', '/Books', '/%62ooks', '/books?a=1&b=2', '/books?b=2&a=1') as $uri) {
            $keys[] = Answers::keyOf('GET', $uri, self::HEADERS);
        }
        $this->assertCount(6, array_unique($keys));
        $this->assertNotContains($key, $keys);
        foreach (array('gzip', 'gzip, deflate, br', 'br;q=1.0, gzip;q=0.8') as $yes) {
            $this->assertStringContainsString("\r\nAccept-Encoding: gzip\r\n", Answers::question(Answers::keyOf('GET', '/books', array('accept-encoding' => $yes) + self::HEADERS)), $yes);
        }
        foreach (array('', 'br', 'gzip;q=0', 'x-gzip') as $no) {
            $this->assertSame($key, Answers::keyOf('GET', '/books', array('accept-encoding' => $no) + self::HEADERS), $no);
        }
    }

    public function testOnlyACompletePublicAnswerMayBeShared(): void
    {
        $this->assertSame(30, Answers::lifetime("HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60, s-maxage=30\r\nVary: Cookie, Authorization"));
        $this->assertSame(60, Answers::lifetime("HTTP/1.1 200 OK\r\ncache-control: PUBLIC, max-age=60"));
        $this->assertSame(86400, Answers::lifetime("HTTP/1.1 200 OK\r\nCache-Control: public, max-age=99999999"));
        foreach (array(
            "HTTP/1.1 404 Not Found\r\nCache-Control: public, max-age=60",
            "HTTP/1.1 302 Found\r\nCache-Control: public, max-age=60",
            "HTTP/1.1 200 OK",
            "HTTP/1.1 200 OK\r\nCache-Control: max-age=60",
            "HTTP/1.1 200 OK\r\nCache-Control: public",
            "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=0",
            "HTTP/1.1 200 OK\r\nCache-Control: private, no-store",
            "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nCache-Control: no-store",
            "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nSet-Cookie: a=1",
            "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nset-cookie : a=1",
            "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nVary: Cookie, Accept-Language",
            "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nVary: *",
            "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nWWW-Authenticate: Basic",
        ) as $head) {
            $this->assertSame(0, Answers::lifetime($head), $head);
        }
    }

    public function testACutAnswerIsNeverKept(): void
    {
        $key = Answers::keyOf('GET', '/cut', self::HEADERS);
        $head = "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nX-Own: 1\r\nConnection: close\r\n";
        foreach (array($head, $head . "\r\nno length", $head . "Content-Length: 10\r\n\r\nshort", $head . "Content-Length: 2\r\n\r\nlong",
            $head . "Transfer-Encoding: chunked\r\n\r\n5\r\nhello\r\n", $head . "Transfer-Encoding: chunked\r\n\r\n5\r\nhel", $head . "Transfer-Encoding: chunked\r\n\r\n5\r\nhelloXX0\r\n\r\n") as $raw) {
            $this->assertFalse(Answers::keep($key, $raw), json_encode(substr($raw, strlen($head))));
            $this->assertNull(Answers::get($key));
        }
        foreach (array("Content-Length: 11\r\n\r\nhello world", "Transfer-Encoding: chunked\r\n\r\n5\r\nhello\r\n6\r\n world\r\n0\r\n\r\n") as $body) {
            $this->assertTrue(Answers::keep($key, $head . $body));
            $kept = Answers::get($key);
            $this->assertStringEndsWith("Age: 0\r\n\r\nhello world", $kept);
            $this->assertStringContainsString("X-Own: 1\r\nContent-Length: 11\r\nX-Caligrafy: kept\r\n", $kept);
            $this->assertStringNotContainsString('chunked', $kept);
            $this->assertStringNotContainsString('Connection', $kept);
        }
    }

    public function testTheMemoryIsBounded(): void
    {
        $body = str_repeat('x', 1000000);
        for ($i = 0; $i < 60; $i++) {
            $this->assertTrue(Answers::keep(Answers::keyOf('GET', "/big/$i", self::HEADERS), "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nContent-Length: 1000000\r\n\r\n$body"));
        }
        $this->assertNull(Answers::get(Answers::keyOf('GET', '/big/0', self::HEADERS)), 'the oldest left');
        $this->assertNotNull(Answers::get(Answers::keyOf('GET', '/big/59', self::HEADERS)));
        $this->assertFalse(Answers::keep(Answers::keyOf('GET', '/huge', self::HEADERS), "HTTP/1.1 200 OK\r\nCache-Control: public, max-age=60\r\nContent-Length: 1500000\r\n\r\n" . str_repeat('x', 1500000)));
    }
}
