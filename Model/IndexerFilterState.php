<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Model;

/**
 * Process-local flag indicating that the default index group's reindexAllInvalid()
 * is currently executing. When active, the IndexerConfigFilterPlugin removes
 * isolated indexers from ConfigInterface::getIndexers() results.
 *
 * This is a singleton (Magento DI default). Each cron group runs in its own PHP
 * process (use_separate_process=1), so this flag is never visible to the
 * index_isolated group.
 */
class IndexerFilterState
{
    private bool $active = false;

    public function activate(): void
    {
        $this->active = true;
    }

    public function deactivate(): void
    {
        $this->active = false;
    }

    public function isActive(): bool
    {
        return $this->active;
    }
}
