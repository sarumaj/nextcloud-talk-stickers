<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\TalkStickers\Tests;

use OCA\TalkStickers\Controller\StickerController;
use OCA\TalkStickers\Service\StickerService;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\RedirectResponse;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * The shipped packs' index for the picker: kept by the browser under its build's address, an
 * old build's address leading to the current one, none before the packs are built.
 */
class IndexTest extends TestCase {
	private function controller(string $build): StickerController {
		$stickers = $this->createStub(StickerService::class);
		$stickers->method('build')->willReturn($build);
		$stickers->method('indexUrl')->willReturn('https://cloud.example/apps/talk_stickers/api/index/' . $build);
		$stickers->method('shippedIndex')->willReturn(['packs' => [['id' => 'noto', 'stickers' => []]]]);
		return new StickerController('talk_stickers', $this->createStub(IRequest::class), $stickers, 'anna');
	}

	public function testTheCurrentBuildsIndexIsKeptAYear(): void {
		$response = $this->controller('packs-20261128120000')->index('packs-20261128120000');
		$this->assertInstanceOf(JSONResponse::class, $response);
		$this->assertSame(Http::STATUS_OK, $response->getStatus());
		$this->assertSame(['packs' => [['id' => 'noto', 'stickers' => []]]], $response->getData());
		// The headers the controller set (getHeaders() adds Nextcloud's own, which need a server).
		$cache = (new \ReflectionProperty(\OCP\AppFramework\Http\Response::class, 'headers'))->getValue($response)['Cache-Control'] ?? '';
		$this->assertStringContainsString('max-age=31536000', $cache);
		$this->assertStringContainsString('immutable', $cache);
	}

	public function testAnOldBuildsAddressLeadsToTheCurrentOne(): void {
		$response = $this->controller('packs-20261128120000')->index('packs-20250101000000');
		$this->assertInstanceOf(RedirectResponse::class, $response);
		$this->assertSame('https://cloud.example/apps/talk_stickers/api/index/packs-20261128120000', $response->getRedirectURL());
	}

	public function testNoIndexBeforeThePacksAreBuilt(): void {
		$this->assertSame(Http::STATUS_NOT_FOUND, $this->controller('')->index('packs-20261128120000')->getStatus());
	}
}
