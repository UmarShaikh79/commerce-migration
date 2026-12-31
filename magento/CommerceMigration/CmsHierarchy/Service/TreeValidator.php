<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Service;

use CommerceMigration\CmsHierarchy\Data\Draft;
use CommerceMigration\CmsHierarchy\Exception\NodeException;
use Magento\Backend\Model\Validator\UrlKey\CompositeUrlKey;

/**
 * Checks a submitted tree and works out the address of every node.
 */
class TreeValidator
{
    private const MAX_ADDRESS = 255;

    /** @var CompositeUrlKey */
    private CompositeUrlKey $urlKeys;

    /**
     * Constructor.
     *
     * @param CompositeUrlKey $urlKeys
     */
    public function __construct(CompositeUrlKey $urlKeys)
    {
        $this->urlKeys = $urlKeys;
    }

    /**
     * The drafts with parents before children, each with its level and address.
     *
     * @param Draft[] $drafts
     * @param array<int,array{title:string,identifier:string}> $pages
     * @return array<int, array{draft: Draft, level: int, url: string}>
     * @throws NodeException
     */
    public function arrange(array $drafts, array $pages): array
    {
        $children = [];
        foreach ($drafts as $draft) {
            $this->check($draft, $pages);
            $children[$draft->parentKey][] = $draft;
        }

        $arranged = [];
        $seen = [];
        $queue = [['', 0, '']];
        while ($queue !== []) {
            [$parentKey, $level, $path] = array_shift($queue);
            foreach ($children[$parentKey] ?? [] as $draft) {
                $slug = $draft->pageId === null ? $draft->identifier : $pages[$draft->pageId]['identifier'];
                $url = ltrim($path . '/' . $slug, '/');
                $this->checkAddress($url, $seen);
                $seen[$url] = true;
                $arranged[] = ['draft' => $draft, 'level' => $level + 1, 'url' => $url];
                $queue[] = [$draft->key, $level + 1, $url];
            }
        }

        if (count($arranged) !== count($drafts)) {
            throw new NodeException(__('Please correct the node data.'));
        }

        return $arranged;
    }

    /**
     * One node on its own.
     *
     * @param Draft $draft
     * @param array<int,array{title:string,identifier:string}> $pages
     * @return void
     * @throws NodeException
     */
    private function check(Draft $draft, array $pages): void
    {
        if ($draft->key === '') {
            throw new NodeException(__('Please correct the node data.'));
        }

        if ($draft->key === $draft->parentKey) {
            throw new NodeException(__('Please correct the node data.'));
        }

        if ($draft->pageId !== null) {
            if (!isset($pages[$draft->pageId])) {
                throw new NodeException(__('A page of the tree no longer exists. Reload and try again.'));
            }

            return;
        }

        if ($draft->label === '') {
            throw new NodeException(__('A node without a page needs a title and a URL key.'));
        }

        if ($draft->identifier === '') {
            throw new NodeException(__('A node without a page needs a title and a URL key.'));
        }

        $errors = $this->urlKeys->validate($draft->identifier);
        if ($errors !== []) {
            throw new NodeException(__((string) reset($errors)));
        }
    }

    /**
     * Two nodes of one tree cannot share an address.
     *
     * @param string $url
     * @param array<string,bool> $seen
     * @return void
     * @throws NodeException
     */
    private function checkAddress(string $url, array $seen): void
    {
        if (isset($seen[$url])) {
            throw new NodeException(__('This URL key is already in use: %1', $url));
        }

        if (strlen($url) > self::MAX_ADDRESS) {
            throw new NodeException(__('The address of a node is too long: %1', $url));
        }
    }
}
