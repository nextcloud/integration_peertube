<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Peertube\Tests\Controller;

use OCA\Peertube\AppInfo\Application;
use OCA\Peertube\AuditLog\AuditLogger;
use OCA\Peertube\AuditLog\Operation;
use OCA\Peertube\Controller\ConfigController;
use OCP\AppFramework\Services\IAppConfig;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\IRequest;
use PHPUnit\Framework\TestCase;

/**
 * Drives ConfigController with the requests the settings pages send and checks
 * every entry it writes to the audit log.
 */
class ConfigControllerAuditLogTest extends TestCase {
	private const INSTANCES = "https://peertube.example\nhttps://video.example/";

	/** @var array<string, array{string, bool}> value and whether it is stored lazily */
	private array $appValues = [];
	/** @var list<array{Operation, string, array<string, mixed>, string, array<string, array{string, bool}>}> operation, message, parameters, the message as admin_audit writes it, the app values at that moment */
	private array $entries = [];

	private function createController(): ConfigController {
		$appConfig = $this->createMock(IAppConfig::class);
		// like on the server before lazy values are loaded, a read without lazy: true gets the default for a value stored lazily (a lazy read sees both)
		$appConfig->method('getAppValueString')->willReturnCallback(function ($k, $d = '', $lazy = false): string {
			[$value, $storedLazy] = $this->appValues[$k] ?? [$d, $lazy];
			return !$storedLazy || $lazy ? $value : $d;
		});
		$appConfig->method('setAppValueString')->willReturnCallback(function ($k, $v, $lazy = false, $sensitive = false): bool {
			$this->appValues[$k] = [$v, $lazy];
			return true;
		});

		$auditLogger = $this->createMock(AuditLogger::class);
		$auditLogger->method('log')->willReturnCallback(function (Operation $operation, string $message, array $parameters = []): void {
			// the real AuditLogger formats the message, and admin_audit runs vsprintf() on it with the parameters
			$events = [];
			$dispatcher = $this->createMock(IEventDispatcher::class);
			$dispatcher->method('dispatchTyped')->willReturnCallback(function (Event $event) use (&$events): void {
				$events[] = $event;
			});
			(new AuditLogger($dispatcher))->log($operation, $message, $parameters);
			$written = vsprintf($events[0]->getLogMessage(), array_values($events[0]->getParameters()));
			$this->entries[] = [$operation, $message, $parameters, $written, $this->appValues];
		});

		return new ConfigController(
			Application::APP_ID,
			$this->createMock(IRequest::class),
			$appConfig,
			$auditLogger,
			'alice',
		);
	}

	/** @return list<array{Operation, array<string, mixed>}> */
	private function operationsAndParameters(): array {
		return array_map(static fn (array $entry) => [$entry[0], $entry[2]], $this->entries);
	}

	public function testInstanceListWritesOneEntryWithItsValue(): void {
		// AdminSettings.vue onInput()
		$this->createController()->setAdminConfig(['instances' => self::INSTANCES]);

		$this->assertSame([[Operation::AdminConfigUpdated, ['config_key' => 'instances', 'config_value' => self::INSTANCES]]], $this->operationsAndParameters());
		$this->assertSame('PeerTube admin setting instances was changed to ' . self::INSTANCES, $this->entries[0][3]);
		// written after the list is stored
		$this->assertSame([self::INSTANCES, false], $this->entries[0][4]['instances'] ?? null);
	}

	public function testTheSameInstanceListWritesNoEntry(): void {
		$this->appValues['instances'] = [self::INSTANCES, false];

		$this->createController()->setAdminConfig(['instances' => self::INSTANCES]);

		$this->assertSame([], $this->entries);
	}

	public function testAnEmptyListThatWasNeverStoredWritesNoEntry(): void {
		$this->createController()->setAdminConfig(['instances' => '']);

		$this->assertSame([], $this->entries);
	}

	public function testClearingTheInstanceListWritesOneEntry(): void {
		$this->appValues['instances'] = [self::INSTANCES, false];

		$this->createController()->setAdminConfig(['instances' => '']);

		$this->assertSame([[Operation::AdminConfigUpdated, ['config_key' => 'instances', 'config_value' => '']]], $this->operationsAndParameters());
	}

	public function testRejectedRequestWritesNoEntry(): void {
		$this->createController()->setAdminConfig(['instances' => self::INSTANCES, 'enabled' => 'no']);
		$this->createController()->setAdminConfig(['instances' => ['not', 'a', 'string']]);

		$this->assertSame([], $this->entries);
	}

	public function testUserPreferencesWriteNoEntry(): void {
		// PersonalSettings.vue onCheckboxChanged()
		$this->createController()->setConfig(['search_enabled' => '0']);

		$this->assertSame([], $this->entries);
	}
}
