<?php

declare(strict_types=1);

use platz1de\EasyEdit\result\TaskResult;
use platz1de\EasyEdit\result\TaskResultPromise;
use platz1de\EasyEdit\session\SessionIdentifier;
use platz1de\EasyEdit\thread\ThreadData;
use platz1de\EasyEdit\utils\ExtendedBinaryStream;

$server = getenv('AXOLOTL_PM_DIR');
if ($server === false || !is_file($server . '/vendor/autoload.php')) {
	throw new RuntimeException('Set AXOLOTL_PM_DIR to an Axolotl-PM checkout with dependencies');
}
require_once $server . '/vendor/autoload.php';
spl_autoload_register(static function (string $class): void {
	$prefix = 'platz1de\\EasyEdit\\';
	if (str_starts_with($class, $prefix)) {
		$file = dirname(__DIR__) . '/src/platz1de/EasyEdit/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
		if (is_file($file)) {
			require_once $file;
		}
	}
});

final class PromiseTestResult extends TaskResult
{
	public function putData(ExtendedBinaryStream $stream): void {}
	public function parseData(ExtendedBinaryStream $stream): void {}
}

foreach (['success', 'failure', 'cancel'] as $outcome) {
	foreach ([false, true] as $serialized) {
		$events = [];
		$promise = new TaskResultPromise();
		$promise->onSuccess(static function () use (&$events): void { $events[] = 'success'; });
		$promise->onFail(static function () use (&$events): void { $events[] = 'failure'; });
		$promise->onCancel(static function () use (&$events): void { $events[] = 'cancel'; });
		$promise->then(static function () use (&$events): void { $events[] = 'finish'; });
		$source = $serialized ? new TaskResultPromise() : $promise;
		if ($outcome === 'failure') {
			$source->reject('test failure');
		} elseif ($outcome === 'cancel') {
			$source->cancel(SessionIdentifier::internal('test cancellation'));
		}
		$source->resolve(new PromiseTestResult());
		if ($serialized) {
			$promise->applyRawPayload($source->getRawPayload());
		}
		$promise->onSuccess(static function () use (&$events): void { $events[] = 'late success'; });
		$expected = $outcome === 'success' ? ['success', 'finish', 'late success'] : [$outcome, 'finish'];
		if ($events !== $expected) {
			throw new RuntimeException("Unexpected callbacks for $outcome (serialized=" . (int) $serialized . '): ' . json_encode($events));
		}
	}
}
echo "Task result promise callbacks passed\n";

ThreadData::clear();
if (ThreadData::getCancelReason()->getName() !== 'Thread shutdown') {
    throw new RuntimeException('Missing shutdown cancellation reason');
}
$reason = SessionIdentifier::internal('test cancellation');
ThreadData::requirePause($reason);
if (ThreadData::getCancelReason() !== $reason) {
    throw new RuntimeException('Explicit cancellation reason was lost');
}
ThreadData::clear();
