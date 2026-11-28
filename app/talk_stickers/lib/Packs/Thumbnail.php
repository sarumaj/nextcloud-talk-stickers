<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\TalkStickers\Packs;

/**
 * The picker's preview of a sticker: a still WebP of at most SIZE pixels, its first frame for an
 * animated one. The picker's cells are 64 pixels, while the sources are 256 to 618 pixels and an
 * animated Noto sticker some 200 to 600 KB: a page of 120 of them was about 40 MB to download and
 * decode. A preview is some 3 to 8 KB; the sticker sent is the original.
 *
 * Made with Imagick when it reads and writes WebP; without it there are no previews and the picker
 * shows the originals, as before. A small or vector original (SVG) gets none: it is as cheap.
 */
final class Thumbnail {
	/** Pixels: twice the picker's 64, for sharp cells on a high-density screen. */
	public const SIZE = 128;
	/** Originals smaller than this are shown as they are. */
	public const MIN_BYTES = 12 * 1024;
	/** The preview's file beside the original: <id>.thumb.webp. */
	public const SUFFIX = '.thumb.webp';
	private const QUALITY = 80;

	private static ?bool $available = null;

	/** Whether Imagick can read and write WebP here. */
	public static function available(): bool {
		if (self::$available === null) {
			self::$available = class_exists(\Imagick::class) && \Imagick::queryFormats('WEBP') !== [];
		}
		return self::$available;
	}

	/** Whether an original of this kind and size gets a preview. */
	public static function wanted(string $extension, int $bytes): bool {
		return $extension !== 'svg' && $bytes >= self::MIN_BYTES && self::available();
	}

	/** The preview of an image (png or webp), or null when it cannot be made. */
	public static function make(string $data, string $extension): ?string {
		if (!self::wanted($extension, strlen($data))) {
			return null;
		}
		// Only the first frame is read: an animated original has dozens, each at full size.
		$path = tempnam(sys_get_temp_dir(), 'talk_stickers');
		if ($path === false) {
			return null;
		}
		try {
			file_put_contents($path, $data);
			$image = new \Imagick();
			$image->setBackgroundColor(new \ImagickPixel('transparent'));
			$image->readImage($extension . ':' . $path . '[0]');
			$image->thumbnailImage(self::SIZE, self::SIZE, true);
			$image->setImageFormat('webp');
			$image->setImageCompressionQuality(self::QUALITY);
			$image->setOption('webp:alpha-quality', '100');
			$preview = $image->getImageBlob();
			$image->clear();
			return $preview !== '' && strlen($preview) < strlen($data) ? $preview : null;
		} catch (\ImagickException) {
			return null;
		} finally {
			@unlink($path);
		}
	}
}
