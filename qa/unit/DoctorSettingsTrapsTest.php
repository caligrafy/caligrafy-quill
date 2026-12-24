<?php

use Caligrafy\Doctor;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2) . '/framework/helpers/session.php';

/**
 * Doctor's settings that silently do nothing (2.26.2): a SESSION_NAME PHP refuses, and a Google tag that never prints
 */
final class DoctorSettingsTrapsTest extends TestCase
{
    protected function tearDown(): void
    {
        foreach (['SESSION_NAME', 'SESSION_DOMAIN', 'GOOGLE_ANALYTICS_ID', 'APP_ENV'] as $name) putenv($name);
    }

    private function check(array $env): array
    {
        foreach ($env as $name => $value) putenv("$name=$value");
        $doctor = new Doctor(sys_get_temp_dir());
        (new ReflectionMethod(Doctor::class, 'settingsTraps'))->invoke($doctor);
        return array_map(fn ($r) => "{$r['status']} {$r['name']}: {$r['message']}", $doctor->results());
    }

    public function testNothingIsSaidWhenTheSettingsAreFine(): void
    {
        $this->assertSame([], $this->check(['SESSION_NAME' => '', 'GOOGLE_ANALYTICS_ID' => '', 'APP_ENV' => 'local']));
        $this->assertSame([], $this->check(['SESSION_NAME' => 'cloud_session', 'GOOGLE_ANALYTICS_ID' => 'G-ABC123', 'APP_ENV' => 'production']));
    }

    public function testASessionNamePhpRefusesIsWarned(): void
    {
        foreach (['12345', 'my-app', 'a b', 'app.session'] as $bad) {
            $this->assertStringStartsWith('WARN Session cookie: SESSION_NAME=' . $bad, $this->check(['SESSION_NAME' => $bad])[0] ?? '', $bad);
        }
    }

    public function testASessionDomainThatIsNotADomainIsWarned(): void
    {
        $this->assertSame([], $this->check(['SESSION_DOMAIN' => 'example.com']));
        $this->assertSame([], $this->check(['SESSION_DOMAIN' => '.example.com']));
        foreach (['https://example.com', 'example.com/app', 'localhost', 'com', 'exa mple.com'] as $bad) {
            $this->assertStringStartsWith('WARN Session cookie: SESSION_DOMAIN=' . $bad, $this->check(['SESSION_DOMAIN' => $bad])[0] ?? '', $bad);
        }
    }

    /** SESSION_DOMAIN (2.41.0): the cookie is shared by the domain and its subdomains, never set for another host */
    public function testTheSessionDomainIsUsedOnlyOnItsOwnHosts(): void
    {
        $this->assertSame('.example.com', caligrafySessionDomain('example.com', 'example.com'));
        $this->assertSame('.example.com', caligrafySessionDomain('.example.com', 'stakes.example.com:443'));
        $this->assertSame('.example.com', caligrafySessionDomain('Example.COM', 'a.b.example.com'));
        foreach (['example.caligrafy.com', 'evilexample.com', 'localhost:8080', 'example.com.evil.net', ''] as $other) {
            $this->assertSame('', caligrafySessionDomain('example.com', $other), $other);
        }
        $this->assertSame('', caligrafySessionDomain('', 'example.com'));
        $this->assertSame('', caligrafySessionDomain('com', 'example.com'));
    }

    public function testAGoogleTagThatNeverPrintsIsWarned(): void
    {
        $this->assertStringContainsString('Universal Analytics', $this->check(['GOOGLE_ANALYTICS_ID' => 'UA-12345-1', 'APP_ENV' => 'production'])[0]);
        $this->assertStringContainsString('only when APP_ENV=production (now local)', $this->check(['GOOGLE_ANALYTICS_ID' => 'G-ABC123', 'APP_ENV' => 'local'])[0]);
    }
}
