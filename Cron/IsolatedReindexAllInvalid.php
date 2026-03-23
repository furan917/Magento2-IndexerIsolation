<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Cron;

use Furan\IndexerIsolation\Model\Config;
use Magento\Framework\Indexer\IndexerInterface;
use Magento\Framework\Indexer\IndexerInterfaceFactory;
use Psr\Log\LoggerInterface;

class IsolatedReindexAllInvalid
{
    private Config $config;
    private IndexerInterfaceFactory $indexerFactory;
    private LoggerInterface $logger;

    public function __construct(
        Config $config,
        IndexerInterfaceFactory $indexerFactory,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->indexerFactory = $indexerFactory;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        foreach ($this->config->getIsolatedIndexerIds() as $indexerId) {
            /** @var \Magento\Indexer\Model\Indexer $indexer */
            $indexer = $this->indexerFactory->create();
            $indexer->load($indexerId);

            if (!$indexer->getId()) {
                $this->logger->warning(
                    sprintf('Furan Indexer Isolation: indexer "%s" not found, skipping', $indexerId)
                );
                continue;
            }

            if ($indexer->isInvalid() && !$indexer->isSuspended()) {
                $this->reindex($indexer, $indexerId);
            }
        }
    }

    private function reindex(IndexerInterface $indexer, string $indexerId): void
    {
        try {
            $startTime = microtime(true);
            $this->logger->info(
                sprintf('Furan Indexer Isolation: starting reindex of %s', $indexerId)
            );
            $indexer->reindexAll();
            $this->logger->info(
                sprintf(
                    'Furan Indexer Isolation: completed reindex of %s in %.1f seconds',
                    $indexerId,
                    microtime(true) - $startTime
                )
            );
        } catch (\Exception $exception) {
            $this->logger->error(
                sprintf('Furan Indexer Isolation: reindex failed for %s: %s', $indexerId, $exception->getMessage()),
                ['exception' => $exception]
            );
        }
    }
}
