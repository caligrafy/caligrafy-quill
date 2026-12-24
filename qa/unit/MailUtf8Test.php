<?php

use Caligrafy\Mail;
use Caligrafy\Notify;
use PHPUnit\Framework\TestCase;

/**
 * 2.41.1 (G207): emails are UTF-8, so a curly apostrophe, an accent or Arabic reach every mail app as written, in the
 * subject and the body; and Notify::html() takes the button as [label, url] or ['label' => ..., 'url' => ...], never
 * drawing an empty one. Nothing is sent: the message is only built.
 */
final class MailUtf8Test extends TestCase
{
    private function mailer()
    {
        $property = new ReflectionProperty(Mail::class, 'mailer');
        $property->setAccessible(true);
        return $property->getValue(new Mail());
    }

    public function testTheMessageIsUtf8InItsHeadersSubjectAndBody(): void
    {
        $mailer = $this->mailer();
        $this->assertSame('utf-8', strtolower($mailer->CharSet));
        $mailer->setFrom('hello@example.test', 'Café ’s table');
        $mailer->addAddress('someone@example.test');
        $mailer->Subject = 'Karim’s table · العربية';
        $mailer->msgHTML('<p>Dory vs Karim’s table, déjà vu, مرحبا</p>');
        $this->assertTrue($mailer->preSend(), $mailer->ErrorInfo);
        $mime = $mailer->getSentMIMEMessage();
        $this->assertMatchesRegularExpression('/charset=utf-8/i', $mime);
        $this->assertStringNotContainsStringIgnoringCase('iso-8859-1', $mime);
        $this->assertStringContainsString('=?utf-8?', strtolower($mime), 'the subject is encoded as UTF-8');
        // the body decodes back to the very same text
        $this->assertStringContainsString('Karim’s table, déjà vu, مرحبا', quoted_printable_decode($mime));
    }

    public function testTheButtonTakesEitherShapeAndIsNeverEmpty(): void
    {
        foreach (array(array('Open the table', 'https://example.test/s/1'), array('label' => 'Open the table', 'url' => 'https://example.test/s/1')) as $button) {
            $html = Notify::html('The recap is ready', array('Read it.'), $button, 'Footer');
            $this->assertStringContainsString('>Open the table</a>', $html);
            $this->assertSame(3, substr_count($html, 'https://example.test/s/1'), 'the button, the address shown and its link');
        }
        foreach (array(null, array('', 'https://example.test'), array('label' => 'Open', 'url' => ''), array()) as $button) {
            $html = Notify::html('Title', array('Text.'), $button, 'Footer');
            $this->assertStringNotContainsString('Or open this address', $html, json_encode($button));
        }
    }
}
