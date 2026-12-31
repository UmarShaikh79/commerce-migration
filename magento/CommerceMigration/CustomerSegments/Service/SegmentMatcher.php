<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Service;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\Condition\RootFactory;
use Magento\Framework\Serialize\Serializer\Json;
use Psr\Log\LoggerInterface;

/**
 * Answers whether one segment fits one customer or visitor.
 */
class SegmentMatcher
{
    /** @var RootFactory */
    private RootFactory $rootFactory;

    /** @var Json */
    private Json $json;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param RootFactory $rootFactory
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(RootFactory $rootFactory, Json $json, LoggerInterface $logger)
    {
        $this->rootFactory = $rootFactory;
        $this->json = $json;
        $this->logger = $logger;
    }

    /**
     * Does the segment fit. A segment that cannot be read fits nobody.
     *
     * @param array $segment Row of the segment table.
     * @param Subject $subject
     * @return bool
     */
    public function fits(array $segment, Subject $subject): bool
    {
        $appliesTo = (int) $segment['apply_to'];
        $excluded = $subject->getCustomerId() ? 2 : 1;
        if ($appliesTo === $excluded) {
            return false;
        }

        if (!$segment['conditions_serialized']) {
            return false;
        }

        try {
            $root = $this->rootFactory->create()->setPrefix('conditions');
            $root->loadArray($this->json->unserialize($segment['conditions_serialized']));

            return $root->isMet($subject);
        } catch (\Exception $exception) {
            $this->logger->error('Segment ' . $segment['segment_id'] . ' cannot be read.', ['exception' => $exception]);

            return false;
        }
    }

    /**
     * Has the segment no conditions at all. A visitor is in such a segment from the start.
     *
     * @param array $segment
     * @return bool
     */
    public function isOpen(array $segment): bool
    {
        $tree = (array) json_decode((string) $segment['conditions_serialized'], true);

        return (int) $segment['apply_to'] !== 1 && empty($tree['conditions']);
    }
}
