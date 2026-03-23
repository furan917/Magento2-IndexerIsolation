<?php

declare(strict_types=1);

namespace Furan\IndexerIsolation\Model\Config\Source;

use Magento\Framework\Data\OptionSourceInterface;
use Magento\Framework\Indexer\ConfigInterface as IndexerConfigInterface;

/**
 * Only exposes indexers that are safe to isolate: no shared_index and no dependents.
 */
class IsolatableIndexers implements OptionSourceInterface
{
    private IndexerConfigInterface $indexerConfig;

    public function __construct(IndexerConfigInterface $indexerConfig)
    {
        $this->indexerConfig = $indexerConfig;
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public function toOptionArray(): array
    {
        $allIndexers = $this->indexerConfig->getIndexers();
        $dependedOn = $this->getDependedOnIndexerIds($allIndexers);

        $options = [];
        foreach ($allIndexers as $indexerId => $indexerData) {
            if (!$this->isSafeToIsolate($indexerId, $indexerData, $dependedOn)) {
                continue;
            }
            $options[] = [
                'value' => $indexerId,
                'label' => ($indexerData['title'] ?? $indexerId) . ' (' . $indexerId . ')',
            ];
        }

        usort($options, fn($left, $right) => strcmp((string) $left['label'], (string) $right['label']));
        return $options;
    }

    /**
     * @param string $indexerId
     * @param array<string, mixed> $indexerData
     * @param array<string, true> $dependedOn
     */
    private function isSafeToIsolate(string $indexerId, array $indexerData, array $dependedOn): bool
    {
        if (!empty($indexerData['shared_index'])) {
            return false;
        }

        if (isset($dependedOn[$indexerId])) {
            return false;
        }

        return true;
    }

    /**
     * @param array<string, array<string, mixed>> $allIndexers
     * @return array<string, true>
     */
    private function getDependedOnIndexerIds(array $allIndexers): array
    {
        $dependedOn = [];
        foreach ($allIndexers as $indexerData) {
            foreach ($indexerData['dependencies'] ?? [] as $dependencyId) {
                $dependedOn[$dependencyId] = true;
            }
        }
        return $dependedOn;
    }
}
