<?php

namespace platz1de\EasyEdit\api;

use Closure;
use platz1de\EasyEdit\EasyEdit;
use platz1de\EasyEdit\result\EditTaskResult;
use platz1de\EasyEdit\result\TaskResultPromise;
use platz1de\EasyEdit\selection\identifier\StoredSelectionIdentifier;
use platz1de\EasyEdit\thread\input\task\CleanStorageTask;
use Throwable;

/** A server-thread completion handle. Partial edits may remain after failure or cancellation. */
final class EditOperation
{
    /** @var list<Closure(int, ?string): void> */
    private array $callbacks = [];
    private bool $finished = false;
    private int $changed = 0;
    private ?string $error = null;

    /** @param TaskResultPromise<EditTaskResult> $promise */
    public function __construct(TaskResultPromise $promise)
    {
        $promise->onFail(function (string $message): void {
            $this->error = $message;
        });
        $promise->onCancel(function (): void {
            $this->error = 'Cancelled';
        });
        $promise->then(function (EditTaskResult $result): void {
            $selection = $result->getSelection();
            if ($selection instanceof StoredSelectionIdentifier && $selection->isValid()) {
                CleanStorageTask::from([$selection]);
            }
            $this->changed = $result->getAffected();
            $this->finished = true;
            $callbacks = $this->callbacks;
            $this->callbacks = [];
            foreach ($callbacks as $callback) {
                $this->invoke($callback);
            }
        });
    }

    /** @param Closure(int, ?string): void $callback Receives the changed count and an error, if any. */
    public function onComplete(Closure $callback): self
    {
        if ($this->finished) {
            $this->invoke($callback);
        } else {
            $this->callbacks[] = $callback;
        }
        return $this;
    }

    /** @param Closure(int, ?string): void $callback */
    private function invoke(Closure $callback): void
    {
        try {
            $callback($this->changed, $this->error);
        } catch (Throwable $error) {
            EasyEdit::getInstance()->getLogger()->logException($error);
        }
    }
}
