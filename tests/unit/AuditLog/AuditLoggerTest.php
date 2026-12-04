<?php

declare(strict_types=1);

/**
 * SPDX-FileCopyrightText: 2026 Nextcloud GmbH and Nextcloud contributors
 * SPDX-License-Identifier: AGPL-3.0-or-later
 */

namespace OCA\Peertube\Tests\AuditLog;

use OCA\Peertube\AuditLog\AuditLogger;
use OCA\Peertube\AuditLog\Operation;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventDispatcher;
use OCP\Log\Audit\CriticalActionPerformedEvent;
use PHPUnit\Framework\TestCase;

class AuditLoggerTest extends TestCase {

	public static function operations(): array {
		return array_map(static fn (Operation $o) => [$o], Operation::cases());
	}

	public function testOperationsKeepTheirValues(): void {
		// log consumers match these values, see Operation
		$this->assertSame([
			'integration_peertube.admin_config.updated',
		], array_map(static fn (Operation $o) => $o->value, Operation::cases()));
	}

	/**
	 * @dataProvider operations
	 */
	public function testOperationIsInTheFormTheServerAccepts(Operation $operation): void {
		// the pattern CriticalActionPerformedEvent checks on Nextcloud 36, with this app's id as the first part
		$this->assertMatchesRegularExpression('/^integration_peertube\.[a-z][a-z0-9_]*\.[a-z][a-z0-9_]*$/', $operation->value);
	}

	/**
	 * @param array<string, mixed> $parameters
	 */
	private function log(string $message, array $parameters, Operation $operation = Operation::AdminConfigUpdated): CriticalActionPerformedEvent {
		$events = [];
		$dispatcher = $this->createMock(IEventDispatcher::class);
		$dispatcher->method('dispatchTyped')->willReturnCallback(function (Event $event) use (&$events): void {
			$events[] = $event;
		});

		(new AuditLogger($dispatcher))->log($operation, $message, $parameters);

		$this->assertCount(1, $events);
		$this->assertInstanceOf(CriticalActionPerformedEvent::class, $events[0]);
		return $events[0];
	}

	/**
	 * @dataProvider operations
	 */
	public function testDispatchesTheMessageAndParametersAndTheOperationWhereSupported(Operation $operation): void {
		$event = $this->log('PeerTube admin setting %s was changed', ['config_key' => 'instances'], $operation);

		$this->assertSame('PeerTube admin setting instances was changed', $event->getLogMessage());
		$this->assertSame(['config_key' => 'instances'], $event->getParameters());
		$this->assertFalse($event->getObfuscateParameters());
		if (method_exists($event, 'getOperation')) {
			$this->assertSame($operation->value, $event->getOperation());
		}
	}

	public function testValuesDoNotChangeTheEntry(): void {
		$parameters = ['config_key' => '{operation}{params}', 'config_value' => '100%s'];

		$event = $this->log('PeerTube admin setting %s was changed to %s', $parameters);

		// the logger replaces {placeholders} in the message, and admin_audit runs vsprintf() on it with the parameters
		$this->assertSame('PeerTube admin setting (operation)(params) was changed to 100%%s', $event->getLogMessage());
		$this->assertSame('PeerTube admin setting (operation)(params) was changed to 100%s', vsprintf($event->getLogMessage(), array_values($parameters)));
		$this->assertSame($parameters, $event->getParameters());
	}
}
