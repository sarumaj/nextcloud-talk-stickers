<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\TalkStickers\Tests;

use OCA\TalkStickers\Packs\Builder;
use OCA\TalkStickers\Packs\Thumbnail;
use OCP\Files\AppData\IAppDataFactory;
use OCP\Files\IAppData;
use OCP\Files\NotFoundException;
use OCP\Files\SimpleFS\ISimpleFile;
use OCP\Files\SimpleFS\ISimpleFolder;
use OCP\Http\Client\IClientService;
use OCP\IAppConfig;
use OCP\ITempManager;
use OCP\Lock\ILockingProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Packs built before the previews get them from the images the app keeps: each large sticker its
 * preview and t in the index, then the index says it has them (thumbs), and nothing is done twice.
 * With Imagick only (the server job's Nextcloud has it).
 */
class ThumbnailsForOldBuildsTest extends TestCase {
	/** @var array<string, string> path => content, of the app data */
	private array $files = [];

	private function folder(string $path): ISimpleFolder {
		$folder = $this->createStub(ISimpleFolder::class);
		$folder->method('getFolder')->willReturnCallback(fn (string $name) => $this->folder("$path/$name"));
		$folder->method('fileExists')->willReturnCallback(fn (string $name) => isset($this->files["$path/$name"]));
		$folder->method('getFile')->willReturnCallback(function (string $name) use ($path) {
			if (!isset($this->files["$path/$name"])) {
				throw new NotFoundException($name);
			}
			return $this->file("$path/$name");
		});
		$folder->method('newFile')->willReturnCallback(function (string $name, $content = null) use ($path) {
			$this->files["$path/$name"] = (string)$content;
			return $this->file("$path/$name");
		});
		return $folder;
	}

	private function file(string $path): ISimpleFile {
		$file = $this->createStub(ISimpleFile::class);
		$file->method('getContent')->willReturnCallback(fn () => $this->files[$path]);
		$file->method('getSize')->willReturnCallback(fn () => strlen($this->files[$path]));
		$file->method('putContent')->willReturnCallback(function ($data) use ($path): void {
			$this->files[$path] = (string)$data;
		});
		return $file;
	}

	private function builder(): Builder {
		$appData = $this->createStub(IAppData::class);
		$appData->method('getFolder')->willReturnCallback(fn (string $name) => $this->folder($name));
		$factory = $this->createStub(IAppDataFactory::class);
		$factory->method('get')->willReturn($appData);
		$config = $this->createStub(IAppConfig::class);
		$config->method('getValueString')->willReturnCallback(fn (string $app, string $key, string $default = '') => $key === 'packs_folder' ? 'packs-20261101000000' : $default);
		return new Builder($factory, $config, $this->createStub(IClientService::class), $this->createStub(ITempManager::class),
			new NullLogger(), $this->createStub(ILockingProvider::class));
	}

	public function testAnOldBuildGetsItsPreviewsOnce(): void {
		if (!Thumbnail::available()) {
			$this->markTestSkipped('Imagick with WebP is not installed');
		}
		$image = new \Imagick();
		$image->newPseudoImage(512, 512, 'plasma:');
		$image->setImageFormat('png');
		$build = 'packs-20261101000000';
		$this->files["$build/noto/1f600.png"] = $image->getImageBlob();
		$this->files["$build/noto/2764.png"] = 'small';
		$this->files["$build/twemoji/1f600.svg"] = str_repeat('<svg/>', 5000);
		$this->files["$build/index.json"] = json_encode(['version' => 'v', 'packs' => [
			['id' => 'noto', 'stickers' => [['i' => '1f600', 'f' => '1f600.png'], ['i' => '2764', 'f' => '2764.png'], ['i' => 'gone', 'f' => 'gone.png']]],
			['id' => 'twemoji', 'stickers' => [['i' => '1f600', 'f' => '1f600.svg']]],
			['id' => 'noto-animated', 'stickers' => []],
		]]);
		$builder = $this->builder();
		$this->assertTrue($builder->needsThumbnails());
		$lines = [];
		$builder->addThumbnails(function (string $line) use (&$lines): void {
			$lines[] = $line;
		});

		$this->assertSame(['noto: 1 previews', 'twemoji: 0 previews', 'noto-animated: 0 previews'], $lines);
		$this->assertArrayHasKey("$build/noto/1f600.thumb.webp", $this->files);
		$this->assertArrayNotHasKey("$build/noto/2764.thumb.webp", $this->files);
		$this->assertArrayNotHasKey("$build/twemoji/1f600.thumb.webp", $this->files);
		$index = json_decode($this->files["$build/index.json"], true);
		$this->assertSame(Thumbnail::SIZE, $index['thumbs']);
		$this->assertSame(1, $index['packs'][0]['stickers'][0]['t']);
		$this->assertArrayNotHasKey('t', $index['packs'][0]['stickers'][1]);
		$this->assertFalse($index['packs'][0]['animated']);
		$this->assertTrue($index['packs'][2]['animated']);
		$this->assertFalse($builder->needsThumbnails());

		$before = $this->files;
		$builder->addThumbnails();
		$this->assertSame($before, $this->files, 'done twice');
	}
}
