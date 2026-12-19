<?php

use PHPUnit\Framework\TestCase;

/** The schema.org product block of a page (default/modules/metadata_body.pug): a rating only when one was given (2.38.0) */
class ProductDataTest extends TestCase
{
    private function block(array $more): string
    {
        $metadata = $more + array('site_name' => 'Shop', 'description' => 'A lamp', 'image' => '/lamp.png', 'amount' => '12.50');
        return Phug::renderFile(dirname(__DIR__, 2) . '/framework/settings/application/views/default/modules/metadata_body.pug', array('metadata' => $metadata));
    }

    public function testNoRatingIsMadeUp()
    {
        foreach (array(array(), array('ratingValue' => 4.5), array('reviewCount' => 12), array('ratingValue' => 0, 'reviewCount' => 0)) as $given) {
            $html = $this->block($given);
            $this->assertStringNotContainsString('aggregateRating', $html, json_encode($given));
            $this->assertStringContainsString('12.50', $html);
        }
    }

    public function testARealRatingIsSaid()
    {
        $html = $this->block(array('ratingValue' => 4.5, 'reviewCount' => 12));
        $this->assertStringContainsString('aggregateRating', $html);
        $this->assertMatchesRegularExpression('/ratingValue"[^>]*>4\.5</', $html);
        $this->assertMatchesRegularExpression('/reviewCount"[^>]*>12</', $html);
    }
}
