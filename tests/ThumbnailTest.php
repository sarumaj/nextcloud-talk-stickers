<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\TalkStickers\Tests;

use OCA\TalkStickers\Packs\Thumbnail;
use PHPUnit\Framework\TestCase;

/**
 * The picker's previews: which originals get one, and what it is (with Imagick only: CI's PHP
 * image has none, the server job's Nextcloud has).
 */
class ThumbnailTest extends TestCase {
	public function testSmallAndVectorOriginalsGetNone(): void {
		$this->assertFalse(Thumbnail::wanted('svg', 500_000));
		$this->assertFalse(Thumbnail::wanted('png', Thumbnail::MIN_BYTES - 1));
		$this->assertNull(Thumbnail::make(str_repeat('x', 100), 'png'));
	}

	public function testALargeImageGetsASmallStillWebp(): void {
		if (!Thumbnail::available()) {
			$this->markTestSkipped('Imagick with WebP is not installed');
		}
		// A noisy 512 pixel PNG: large, as the sources are.
		$image = new \Imagick();
		$image->newPseudoImage(512, 512, 'plasma:');
		$image->setImageFormat('png');
		$png = $image->getImageBlob();
		$this->assertGreaterThanOrEqual(Thumbnail::MIN_BYTES, strlen($png));
		$preview = Thumbnail::make($png, 'png');
		$this->assertNotNull($preview);
		$this->assertLessThan(strlen($png), strlen($preview));
		$read = new \Imagick();
		$read->readImageBlob($preview);
		$this->assertSame('WEBP', $read->getImageFormat());
		$this->assertSame(Thumbnail::SIZE, max($read->getImageWidth(), $read->getImageHeight()));
		$this->assertSame(1, $read->getNumberImages());
	}

	public function testAnAnimatedImageGivesItsFirstFrameOnly(): void {
		if (!Thumbnail::available()) {
			$this->markTestSkipped('Imagick with WebP is not installed');
		}
		$frames = new \Imagick();
		foreach (['plasma:red-blue', 'plasma:green-yellow', 'plasma:white-black'] as $source) {
			$frame = new \Imagick();
			$frame->newPseudoImage(512, 512, $source);
			$frame->setImageFormat('webp');
			$frames->addImage($frame);
		}
		$frames->setFormat('webp');
		$webp = $frames->getImagesBlob();
		$preview = Thumbnail::make($webp, 'webp');
		$this->assertNotNull($preview);
		$read = new \Imagick();
		$read->readImageBlob($preview);
		$this->assertSame(1, $read->getNumberImages());
	}
}
