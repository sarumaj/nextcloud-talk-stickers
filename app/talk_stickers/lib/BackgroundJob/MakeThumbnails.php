<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

namespace OCA\TalkStickers\BackgroundJob;

use OCA\TalkStickers\Packs\Builder;
use OCA\TalkStickers\Packs\BuildRunningException;
use OCP\AppFramework\Utility\ITimeFactory;
use OCP\BackgroundJob\QueuedJob;
use Psr\Log\LoggerInterface;

/**
 * Adds the picker's previews to packs built before them (Migration\QueuePacks), from the images
 * the app keeps: nothing is downloaded. Some minutes of CPU, once; occ talk_stickers:packs
 * --thumbnails does the same at once.
 */
class MakeThumbnails extends QueuedJob {
	public function __construct(
		ITimeFactory $time,
		private Builder $builder,
		private LoggerInterface $logger,
	) {
		parent::__construct($time);
	}

	protected function run($argument): void {
		if (!$this->builder->needsThumbnails()) {
			return;
		}
		try {
			$this->builder->addThumbnails(fn (string $line) => $this->logger->info('Sticker previews: ' . $line));
		} catch (BuildRunningException) {
			// A build is running: it makes them itself.
		} catch (\Throwable $e) {
			$this->logger->error('The sticker previews could not be made; occ talk_stickers:packs --thumbnails tries again', ['exception' => $e]);
		}
	}
}
