<?php

use PHPUnit\Framework\TestCase;
use Caligrafy\View;

require_once __DIR__ . '/../../framework/core/View.php';

/**
 * G203 (2.40.2): every page view() prints starts with the script that follows a gate refusing its calls
 */
class ViewGateTest extends TestCase
{
    public function testTheScriptComesFirstInTheHead()
    {
        $html = View::withGate('<!DOCTYPE html><html><head lang="en"><title>Game</title><script src="/game.js"></script></head><body></body></html>');
        $this->assertSame(1, substr_count($html, View::GATE_SCRIPT));
        $this->assertLessThan(strpos($html, '<title>'), strpos($html, View::GATE_SCRIPT));
        $this->assertStringStartsWith('<!DOCTYPE html><html><head lang="en"><script>', $html);
    }

    public function testOnlyTheFirstHeadAndNothingWithoutOne()
    {
        $this->assertSame('<p>no head</p>', View::withGate('<p>no head</p>'));
        $this->assertSame('', View::withGate(''));
        $html = View::withGate('<head></head><template><head></head></template>');
        $this->assertSame(1, substr_count($html, View::GATE_SCRIPT));
        $this->assertSame(1, substr_count(View::withGate('<header>x</header><head></head>'), View::GATE_SCRIPT));
        $this->assertStringStartsWith('<header>x</header><head><script>', View::withGate('<header>x</header><head></head>'));
    }

    public function testTheScriptFollowsOnlyA401WithTheHeaderToASafeAddress()
    {
        $this->assertStringContainsString('s===401', View::GATE_SCRIPT);
        $this->assertStringContainsString('X-Caligrafy-Location', View::GATE_SCRIPT);
        $this->assertStringContainsString('/^https:\/\//', View::GATE_SCRIPT);
        $this->assertStringContainsString('window.fetch', View::GATE_SCRIPT);
        $this->assertStringContainsString('XMLHttpRequest', View::GATE_SCRIPT);
        $this->assertStringNotContainsString('</script><', substr(View::GATE_SCRIPT, 0, -9));
    }
}
