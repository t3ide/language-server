<?php

declare(strict_types=1);

namespace T3IDE\LanguageServer\Core\Request;

use Amp\Cancellation;
use Amp\DeferredCancellation;

final class RequestTracker
{
    /**
     * @var array<int|string,DeferredCancellation>
     */
    private array $sources = [];

    public function createSource(int|string $id): Cancellation
    {
        $source = new DeferredCancellation();
        $this->sources[$id] = $source;
        return $source->getCancellation();
    }

    public function cancel(int|string $id): void
    {
        if (isset($this->sources[$id])) {
            $this->sources[$id]->cancel();
            $this->remove($id);
        }
    }

    public function getCancellable(int|string $id): ?Cancellation
    {
        return isset($this->sources[$id]) ? $this->sources[$id]->getCancellation() : null;
    }

    public function remove(int|string $id): void
    {
        unset($this->sources[$id]);
    }
}
