<?php

use Caligrafy\Auth;
use Caligrafy\Context;
use Caligrafy\Route;
use PHPUnit\Framework\TestCase;

/**
 * Auth::accounts (2.39.0): people sign in with accounts that live on another site. No users table here: the session is
 * the person, asked of the other site again every few minutes, and signed out when the account is gone.
 */
final class AuthAccountsTest extends TestCase
{
    private $saved;
    private $asked = 0;
    private $exists = true;

    protected function setUp(): void
    {
        $this->saved = $_SESSION ?? null;
        $_SESSION = array();
        $this->asked = 0;
        $this->exists = true;
        Auth::accounts(QaAuthUser::class, array('every' => 300, 'check' => function ($user) {
            $this->asked++;
            return $this->exists;
        }));
    }

    protected function tearDown(): void
    {
        Route::reset();
        Auth::reset();
        if ($this->saved === null) {
            unset($_SESSION);
        } else {
            $_SESSION = $this->saved;
        }
    }

    private function ann(): array
    {
        return array('id' => 7, 'username' => 'ann@example.test', 'permissions' => 3);
    }

    public function testThePersonIsKeptInTheSessionWithNoTable(): void
    {
        $this->assertTrue(Auth::external());
        $this->assertTrue(Auth::authorize($this->ann()));
        $this->assertTrue(Auth::authorized());
        $user = Auth::user();
        $this->assertInstanceOf(QaAuthUser::class, $user);
        $this->assertSame(array(7, 'ann@example.test', 3), array($user->id, $user->username, $user->permissions));
        $this->assertSame(3, (new Context('web', Auth::user()))->level());
        $this->assertSame(0, $this->asked);                                   // just signed in: nothing to ask yet
    }

    public function testTheOtherSiteIsAskedEveryFewMinutesAndAGoneAccountIsSignedOut(): void
    {
        Auth::authorize($this->ann());
        $_SESSION[Auth::CHECKED] = time() - 301;
        $this->assertTrue(Auth::authorized());
        $this->assertSame(1, $this->asked);
        $this->assertTrue(Auth::authorized());
        $this->assertSame(1, $this->asked);                                   // asked once in 5 minutes
        $_SESSION[Auth::CHECKED] = time() - 301;
        $this->exists = false;
        $this->assertFalse(Auth::authorized());
        $this->assertNull(Auth::user());
        $this->assertFalse(Auth::authorized());
    }

    public function testAnOtherSiteThatCannotAnswerLeavesThePersonSignedIn(): void
    {
        Auth::authorize($this->ann());
        $_SESSION[Auth::CHECKED] = time() - 301;
        $this->exists = null;
        $this->assertTrue(Auth::authorized());
        $this->assertTrue(Auth::authorized());
        $this->assertSame(2, $this->asked);                                   // not found yet: asked again
        Auth::accounts(QaAuthUser::class, array('check' => function () { throw new RuntimeException('down'); }));
        $this->assertTrue(Auth::authorized());
    }

    public function testACheckThatAsksWhetherSomeoneIsSignedInDoesNotStartItself(): void
    {
        // the check's own code (an API client that signs out on a refusal) asks authorized() again: once, not in a loop
        $calls = 0;
        Auth::accounts(QaAuthUser::class, array('check' => function () use (&$calls) {
            $calls++;
            if ($calls > 5) throw new LogicException('the check started itself again');
            if (Auth::authorized()) Auth::unauthorize();
            return false;
        }));
        Auth::authorize($this->ann());
        $_SESSION[Auth::CHECKED] = time() - 301;
        $this->assertFalse(Auth::authorized());
        $this->assertSame(1, $calls);
        $this->assertNull(Auth::user());
    }

    public function testATokenOfAPersonNeedsFind(): void
    {
        $token = array('id' => 1, 'user_id' => 7, 'scopes' => array('*'));
        $this->assertNull(Auth::find(7));
        $this->assertFalse(Context::forToken($token)->allows('books:read'));  // a person no site can find is not someone
        Auth::accounts(QaAuthUser::class, array('find' => function ($id) { return $id === 7 ? $this->ann() : null; }));
        $this->assertSame('ann@example.test', Auth::find(7)->username);
        $this->assertTrue(Context::forToken($token)->allows('books:read', 3));
        $this->assertNull(Auth::find(8));
    }

    public function testSigningOutAndRouteAuth(): void
    {
        Auth::authorize($this->ann());
        Auth::unauthorize();
        $this->assertFalse(Auth::authorized());
        $this->assertArrayNotHasKey(Auth::CHECKED, $_SESSION);
        $this->expectException(LogicException::class);
        Route::auth();
    }

    public function testAUsersTableAgainIsTheUsual(): void
    {
        Auth::authentication(QaAuthUser::class, 'users');
        $this->assertFalse(Auth::external());
    }
}
