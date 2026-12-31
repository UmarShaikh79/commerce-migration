<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade;

use CommerceMigration\Data\Upgrade\ClassReference;
use CommerceMigration\ResourceModel\Upgrade\ClassReferenceResource;
use CommerceMigration\Service\Store\ProjectClassFinder;

/**
 * commerce.dependency.class: an attribute must not name a class the new project does not have.
 * The project is asked, so no list of Commerce or extension names is kept here.
 */
class AttributeClassCleaner
{
    private const MAGENTO = 'Magento\\';

    /** A list attribute with no source crashes outside the catalogue, so it gets Magento's standard one. */
    private const SOURCES = [
        'select' => 'Magento\\Eav\\Model\\Entity\\Attribute\\Source\\Table',
        'multiselect' => 'Magento\\Eav\\Model\\Entity\\Attribute\\Source\\Table',
        'boolean' => 'Magento\\Eav\\Model\\Entity\\Attribute\\Source\\Boolean',
    ];

    private ProjectClassFinder $classFinder;

    public function __construct(ProjectClassFinder $classFinder)
    {
        $this->classFinder = $classFinder;
    }

    /**
     * Magento's own missing classes are Commerce ones and are cleared. Anyone else's needs the owner's word,
     * because installing the extension may be the better answer.
     *
     * @param ClassReferenceResource $resource
     * @param string $projectDir
     * @param bool $approved Whether classes of other vendors may be cleared.
     * @param string $recordFile Gets every cleared value.
     * @param callable $say
     * @return bool False when nothing was changed because approval is missing.
     */
    public function execute(
        ClassReferenceResource $resource,
        string $projectDir,
        bool $approved,
        string $recordFile,
        callable $say
    ): bool {
        $references = $resource->references();
        $named = array_values(array_unique(array_map(
            static fn (ClassReference $reference): string => (string) $reference->getClassName(),
            $references
        )));
        $missing = $named === [] ? [] : $this->classFinder->missing($projectDir, $named);
        if ($missing === []) {
            return true;
        }

        $others = array_filter(
            $missing,
            static fn (string $class): bool => !str_starts_with(ltrim($class, '\\'), self::MAGENTO)
        );
        foreach ($others as $class) {
            $say('An attribute names a class this project does not have: ' . $class);
        }

        if ($others !== [] && !$approved) {
            $say('Install the extension that has it, or run again with --approve-classes to clear the reference.');

            return false;
        }

        $cleared = 0;
        foreach ($references as $reference) {
            if (!in_array($reference->getClassName(), $missing, true)) {
                continue;
            }

            $line = implode("\t", [
                $reference->getTable(),
                $reference->getAttributeId(),
                $reference->getColumn(),
                $reference->getClassName(),
            ]);
            // Recorded first, so a value is never gone without a trace.
            file_put_contents($recordFile, $line . "\n", FILE_APPEND);
            $resource->replace($reference, self::SOURCES[$reference->getInput()] ?? null);
            $cleared++;
        }

        $say("Cleared $cleared references to classes the project does not have. See " . basename($recordFile) . '.');

        return true;
    }
}
