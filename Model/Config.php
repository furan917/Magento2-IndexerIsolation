<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;

class Config
{
    private const XML_PATH_ENABLED = 'system/indexer_isolation/enabled';
    private const XML_PATH_INDEXER_IDS = 'system/indexer_isolation/indexer_ids';

    public const ISOLATED_MVIEW_GROUP = 'index_isolated';

    private ScopeConfigInterface $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH_ENABLED);
    }

    /**
     * @return string[]
     */
    public function getIsolatedIndexerIds(): array
    {
        if (!$this->isEnabled()) {
            return [];
        }

        $value = $this->scopeConfig->getValue(self::XML_PATH_INDEXER_IDS);
        if (empty($value)) {
            return [];
        }

        return array_filter(array_map('trim', explode(',', (string) $value)));
    }
}
