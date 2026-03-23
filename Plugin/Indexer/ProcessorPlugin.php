<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Plugin\Indexer;

use Furan\IndexerIsolation\Model\Config;
use Furan\IndexerIsolation\Model\IndexerFilterState;
use Magento\Indexer\Model\Processor;

/**
 * Sets an in-memory flag for the duration of reindexAllInvalid() so that
 * IndexerConfigFilterPlugin can remove isolated indexers from the iteration.
 * No DB writes, no race conditions with the index_isolated cron group.
 */
class ProcessorPlugin
{
    private Config $config;
    private IndexerFilterState $filterState;

    public function __construct(
        Config $config,
        IndexerFilterState $filterState
    ) {
        $this->config = $config;
        $this->filterState = $filterState;
    }

    /**
     * @param Processor $subject
     * @param callable $proceed
     */
    public function aroundReindexAllInvalid(Processor $subject, callable $proceed): void
    {
        if (empty($this->config->getIsolatedIndexerIds())) {
            $proceed();
            return;
        }

        $this->filterState->activate();
        try {
            $proceed();
        } finally {
            $this->filterState->deactivate();
        }
    }
}
