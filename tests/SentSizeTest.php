<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\TalkStickers\Tests;

use OCA\TalkStickers\Service\StickerService;
use PHPUnit\Framework\TestCase;

/**
 * A still sticker is sent at most 256 pixels large, in its own format; a small one as it is.
 * With Imagick only (the server job's Nextcloud has it).
 */
class SentSizeTest extends TestCase {
	private function capped(string $data, string $mime): ?array {
		$service = (new \ReflectionClass(StickerService::class))->newInstanceWithoutConstructor();
		return (new \ReflectionMethod(StickerService::class, 'capped'))->invoke($service, $data, $mime);
	}

	private function image(int $pixels, string $format): string {
		$image = new \Imagick();
		$image->newPseudoImage($pixels, $pixels, 'plasma:');
		$image->setImageFormat($format);
		return $image->getImageBlob();
	}

	protected function setUp(): void {
		if (!class_exists(\Imagick::class)) {
			$this->markTestSkipped('Imagick is not installed');
		}
	}

	public function testALargeStillStickerIsSentAt256Pixels(): void {
		foreach (['png' => 'image/png', 'jpeg' => 'image/jpeg'] as $format => $mime) {
			$original = $this->image(512, $format);
			$capped = $this->capped($original, $mime);
			$this->assertNotNull($capped, $format);
			$this->assertSame($mime, $capped['mime']);
			$this->assertSame([256, 256], array_slice(getimagesizefromstring($capped['data']), 0, 2));
			$this->assertLessThan(strlen($original), strlen($capped['data']));
		}
	}

	public function testASmallStickerIsSentAsItIs(): void {
		$this->assertNull($this->capped($this->image(200, 'png'), 'image/png'));
		$this->assertNull($this->capped('not an image', 'image/png'));
	}
}
