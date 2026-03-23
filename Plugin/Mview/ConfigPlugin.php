<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Plugin\Mview;

use Furan\IndexerIsolation\Model\Config;
use Magento\Framework\Mview\ConfigInterface as MviewConfigInterface;

/**
 * Dynamically overrides the mview group attribute for isolated indexers.
 *
 * When enabled, isolated views return group="index_isolated" instead of "indexer",
 * causing Mview\Processor::update('indexer') to skip them. The dedicated cron jobs
 * in the index_isolated group pick them up via Mview\Processor::update('index_isolated').
 *
 * When disabled, views are returned unmodified and the default index group processes them.
 */
class ConfigPlugin
{
    private Config $config;

    public function __construct(Config $config)
    {
        $this->config = $config;
    }

    /**
     * @param MviewConfigInterface $subject
     * @param array<string, mixed> $result
     * @param string $viewId
     * @return array<string, mixed>
     */
    public function afterGetView(MviewConfigInterface $subject, array $result, string $viewId): array
    {
        if (!$this->config->isEnabled()) {
            return $result;
        }

        $isolatedIds = $this->config->getIsolatedIndexerIds();
        if (in_array($viewId, $isolatedIds, true) && ($result['group'] ?? '') === 'indexer') {
            $result['group'] = Config::ISOLATED_MVIEW_GROUP;
        }

        return $result;
    }

    /**
     * @param MviewConfigInterface $subject
     * @param array<string, array<string, mixed>> $result
     * @return array<string, array<string, mixed>>
     */
    public function afterGetViews(MviewConfigInterface $subject, array $result): array
    {
        if (!$this->config->isEnabled()) {
            return $result;
        }

        $isolatedIds = $this->config->getIsolatedIndexerIds();
        foreach ($result as $viewId => &$viewData) {
            if (in_array($viewId, $isolatedIds, true) && ($viewData['group'] ?? '') === 'indexer') {
                $viewData['group'] = Config::ISOLATED_MVIEW_GROUP;
            }
        }

        return $result;
    }
}
