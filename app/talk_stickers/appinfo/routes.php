<?php

declare(strict_types=1);

// SPDX-License-Identifier: AGPL-3.0-or-later

return [
	'routes' => [
		// The page for phones, whose Talk apps have no Smart Picker: a sticker is
		// shared to Talk from there.
		['name' => 'page#index', 'url' => '/', 'verb' => 'GET'],
		// The catalogue the picker shows: the person's own packs, and where the shipped
		// packs' index is.
		['name' => 'sticker#packs', 'url' => '/api/packs', 'verb' => 'GET'],
		// The shipped packs' index, under the name of its build: the browser keeps it until a
		// new build (an update of the app that changes the packs) gives it another address.
		['name' => 'sticker#index', 'url' => '/api/index/{build}', 'verb' => 'GET',
			'requirements' => ['build' => 'packs-[0-9]{14}']],
		// A sent sticker: the link in the message, and its image.
		['name' => 'sticker#show', 'url' => '/s/{pack}/{id}', 'verb' => 'GET',
			'requirements' => ['pack' => '[a-z0-9-]+', 'id' => '[A-Za-z0-9-]+']],
		// The shipped packs' images (built into the app data, served from there), and the
		// picker's previews of the large ones (<id>.thumb.webp).
		['name' => 'sticker#image', 'url' => '/img/{pack}/{file}', 'verb' => 'GET',
			'requirements' => ['pack' => '[a-z0-9-]+', 'file' => '[A-Za-z0-9-]+(?:\\.thumb)?\\.(?:png|webp|svg)']],
	],
];
