<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Cron;

use Furan\IndexerIsolation\Model\Config;
use Magento\Framework\Mview\ProcessorInterface as MviewProcessorInterface;
use Psr\Log\LoggerInterface;

class IsolatedClearChangelog
{
    private Config $config;
    private MviewProcessorInterface $mviewProcessor;
    private LoggerInterface $logger;

    public function __construct(
        Config $config,
        MviewProcessorInterface $mviewProcessor,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->mviewProcessor = $mviewProcessor;
        $this->logger = $logger;
    }

    public function execute(): void
    {
        if (!$this->config->isEnabled()) {
            return;
        }

        try {
            $this->mviewProcessor->clearChangelog(Config::ISOLATED_MVIEW_GROUP);
        } catch (\Exception $exception) {
            $this->logger->error(
                sprintf('Furan Indexer Isolation: changelog clear failed: %s', $exception->getMessage()),
                ['exception' => $exception]
            );
        }
    }
}
