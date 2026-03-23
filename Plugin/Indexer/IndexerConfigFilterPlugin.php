<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Plugin\Indexer;

use Furan\IndexerIsolation\Model\Config;
use Furan\IndexerIsolation\Model\IndexerFilterState;
use Magento\Framework\Indexer\ConfigInterface;

/**
 * When the IndexerFilterState flag is active, removes isolated indexer IDs
 * from the getIndexers() result. This causes Processor::reindexAllInvalid()
 * to skip them without any DB state manipulation.
 *
 * The flag is only active during the default index group's reindexAllInvalid() call.
 * CLI, admin grid, and the index_isolated cron group (separate PHP process) are unaffected.
 */
class IndexerConfigFilterPlugin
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
     * @param ConfigInterface $subject
     * @param array<string, array<string, mixed>> $result
     * @return array<string, array<string, mixed>>
     */
    public function afterGetIndexers(ConfigInterface $subject, array $result): array
    {
        if (!$this->filterState->isActive()) {
            return $result;
        }

        $isolatedIds = $this->config->getIsolatedIndexerIds();
        if (empty($isolatedIds)) {
            return $result;
        }

        return array_diff_key($result, array_flip($isolatedIds));
    }
}
