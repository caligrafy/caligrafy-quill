<?php

use Caligrafy\Errors;
use PHPUnit\Framework\TestCase;

final class ErrorsTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_ACCEPT']);
    }

    public function testStatusOfErrorCodes(): void
    {
        $this->assertSame(404, Errors::status(1001));
        $this->assertSame(401, Errors::status(1004));
        $this->assertSame(403, Errors::status(3000));
        $this->assertSame(500, Errors::status(9999));
        $this->assertSame(404, Errors::status('1001'));
    }

    public function testRaiseKeepsCodeAndMessage(): void
    {
        $e = Errors::raise(1001);
        $this->assertSame(1001, $e->getCode());
        $this->assertSame(Errors::get(1001), $e->getMessage());
    }

    /**
     * respond() is private and writes the body: it is called through reflection and its output captured
     * (headers are not sent from the CLI, so only the body is checked)
     */
    public function testJsonErrorShapeForApiRequests(): void
    {
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        $body = $this->respond(404, 1001, '[ERROR 1001] Not found');
        $this->assertSame(['error' => ['code' => 1001, 'message' => 'Not found']], json_decode($body, true));
    }

    public function testPlainTextErrorForHtmlRequests(): void
    {
        $_SERVER['HTTP_ACCEPT'] = 'text/html, application/json';
        $this->assertSame('[ERROR 1001] Not found', $this->respond(404, 1001, '[ERROR 1001] Not found'));
    }

    /**
     * handle() (2.37.1): only framework errors and ServiceError keep their message; any other exception, a PDOException
     * included, is a 500 with the generic message unless APP_DEBUG is true
     */
    public function testHandleHidesUnknownMessagesWithoutDebug(): void
    {
        if (defined('APP_DEBUG') && filter_var(APP_DEBUG, FILTER_VALIDATE_BOOLEAN)) {
            $this->markTestSkipped('APP_DEBUG is true in this run');
        }
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        $this->assertSame(['error' => ['code' => 500, 'message' => 'Internal Server Error']], json_decode($this->handle(new LogicException('secret detail')), true));
        $pdo = new PDOException('SQLSTATE[HY000] [2002] Connection refused for user root@db', 2002);
        $this->assertSame(['error' => ['code' => 500, 'message' => 'Internal Server Error']], json_decode($this->handle($pdo), true));
        $this->assertSame(['error' => ['code' => 1001, 'message' => 'Invalid Controller or Action']], json_decode($this->handle(Errors::raise(1001)), true));
    }

    public function testHandleAnswersAServiceErrorWithItsStatusAndMessage(): void
    {
        $_SERVER['HTTP_ACCEPT'] = 'application/json';
        $this->assertSame(['error' => ['code' => 404, 'message' => 'No such book']], json_decode($this->handle(Caligrafy\ServiceError::notFound('No such book')), true));
    }

    private function handle(Throwable $e): string
    {
        ob_start();
        Errors::handle($e);
        return ob_get_clean();
    }

    private function respond($status, $code, $message): string
    {
        ob_start();
        (new ReflectionMethod(Errors::class, 'respond'))->invoke(null, $status, $code, $message);
        return ob_get_clean();
    }
}
