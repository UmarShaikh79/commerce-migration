<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model\ResourceModel;

use CommerceMigration\NegotiableQuote\Model\Status;
use Magento\Framework\App\ResourceConnection;

/**
 * The quote tables, which keep the names and columns of Commerce.
 */
class Quotes
{
    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /**
     * Constructor.
     *
     * @param ResourceConnection $resource
     */
    public function __construct(
        ResourceConnection $resource
    ) {
        $this->resource = $resource;
    }

    /**
     * Whether a company may ask for quotes.
     *
     * @param int $companyId
     * @return bool
     */
    public function isCompanyEnabled(int $companyId): bool
    {
        $select = $this->connection()->select()
            ->from($this->table('negotiable_quote_company_config'), ['is_quote_enabled'])
            ->where('company_entity_id = ?', $companyId);

        return (int) $this->connection()->fetchOne($select) === 1;
    }

    /**
     * Let a company ask for quotes, or stop it.
     *
     * @param int $companyId
     * @param bool $enabled
     * @return bool False when there is no such company.
     */
    public function enableCompany(int $companyId, bool $enabled): bool
    {
        $select = $this->connection()->select()
            ->from($this->table('company'), ['entity_id'])
            ->where('entity_id = ?', $companyId);
        if ($this->connection()->fetchOne($select) === false) {
            return false;
        }

        $row = ['company_entity_id' => $companyId, 'is_quote_enabled' => (int) $enabled];
        $this->connection()->insertOnDuplicate(
            $this->table('negotiable_quote_company_config'),
            $row,
            ['is_quote_enabled']
        );

        return true;
    }

    /**
     * One quote with its grid values, or an empty array.
     *
     * @param int $quoteId
     * @return array<string, mixed>
     */
    public function find(int $quoteId): array
    {
        $columns = [
            'company_id', 'company_name', 'customer_id', 'submitted_by', 'quote_currency_code',
            'store_id', 'created_at', 'grand_total',
        ];
        $select = $this->connection()->select()
            ->from(['q' => $this->table('negotiable_quote')])
            ->joinLeft(['g' => $this->table('negotiable_quote_grid')], 'g.entity_id = q.quote_id', $columns)
            ->where('q.quote_id = ?', $quoteId);

        return $this->connection()->fetchRow($select) ?: [];
    }

    /**
     * Quotes of these customers, or of everyone, newest first.
     *
     * @param int[]|null $customerIds
     * @return array<int, array<string, mixed>>
     */
    public function listed(?array $customerIds = null): array
    {
        if ($customerIds === []) {
            return [];
        }

        $select = $this->connection()->select()
            ->from($this->table('negotiable_quote_grid'))
            ->order('entity_id DESC')
            ->limit(500);
        if ($customerIds !== null) {
            $select->where('customer_id IN (?)', $customerIds);
        }

        return $this->connection()->fetchAll($select);
    }

    /**
     * Store a new quote.
     *
     * @param array<string,mixed> $quote
     * @param array<string,mixed> $grid
     * @return void
     */
    public function create(array $quote, array $grid): void
    {
        $this->connection()->insert($this->table('negotiable_quote'), $quote);
        $this->connection()->insert($this->table('negotiable_quote_grid'), $grid);
    }

    /**
     * Remove a quote; comments, history and files rows go with it.
     *
     * @param int $quoteId
     * @return void
     */
    public function delete(int $quoteId): void
    {
        $this->connection()->delete($this->table('negotiable_quote_grid'), ['entity_id = ?' => $quoteId]);
        $this->connection()->delete($this->table('negotiable_quote'), ['quote_id = ?' => $quoteId]);
    }

    /**
     * Keep the list price of cart lines that have none stored yet.
     *
     * @param array<int,float> $prices Item id to price.
     * @return void
     */
    public function keepOriginalPrices(array $prices): void
    {
        foreach ($prices as $itemId => $price) {
            $row = ['quote_item_id' => $itemId, 'original_price' => $price];
            $this->connection()->insertOnDuplicate($this->table('negotiable_quote_item'), $row, ['quote_item_id']);
        }
    }

    /**
     * Take new list prices for cart lines.
     *
     * @param array<int,float> $prices Item id to price.
     * @return void
     */
    public function replaceOriginalPrices(array $prices): void
    {
        foreach ($prices as $itemId => $price) {
            $row = ['quote_item_id' => $itemId, 'original_price' => $price];
            $this->connection()->insertOnDuplicate(
                $this->table('negotiable_quote_item'),
                $row,
                ['original_price']
            );
        }
    }

    /**
     * The list prices of the lines of a quote.
     *
     * @param int $quoteId
     * @return array<int, float>
     */
    public function originalPrices(int $quoteId): array
    {
        $select = $this->connection()->select()
            ->from(['n' => $this->table('negotiable_quote_item')], ['quote_item_id', 'original_price'])
            ->join(['i' => $this->table('quote_item')], 'i.item_id = n.quote_item_id', [])
            ->where('i.quote_id = ?', $quoteId);

        return array_map('floatval', $this->connection()->fetchPairs($select));
    }

    /**
     * Change the quote and its grid row.
     *
     * @param int $quoteId
     * @param array<string,mixed> $values Columns of negotiable_quote.
     * @param array<string,mixed> $grid Columns of negotiable_quote_grid.
     * @return void
     */
    public function update(int $quoteId, array $values, array $grid = []): void
    {
        if ($values !== []) {
            $this->connection()->update($this->table('negotiable_quote'), $values, ['quote_id = ?' => $quoteId]);
        }

        if (isset($values['status'])) {
            $grid['status'] = $values['status'];
        }

        $grid['updated_at'] = gmdate('Y-m-d H:i:s');
        $this->connection()->update($this->table('negotiable_quote_grid'), $grid, ['entity_id = ?' => $quoteId]);
    }

    /**
     * Write one line of history.
     *
     * @param int $quoteId
     * @param string $status
     * @param int $authorId
     * @param bool $seller
     * @return void
     */
    public function addHistory(int $quoteId, string $status, int $authorId, bool $seller): void
    {
        $row = [
            'quote_id' => $quoteId,
            'is_seller' => (int) $seller,
            'author_id' => $authorId,
            'is_draft' => 0,
            'status' => $status,
        ];
        $this->connection()->insert($this->table('negotiable_quote_history'), $row);
    }

    /**
     * The history of a quote, oldest first.
     *
     * @param int $quoteId
     * @return array<int, array<string, mixed>>
     */
    public function history(int $quoteId): array
    {
        $select = $this->connection()->select()
            ->from($this->table('negotiable_quote_history'))
            ->where('quote_id = ?', $quoteId)
            ->where('is_draft = ?', 0)
            ->order('history_id');

        return $this->connection()->fetchAll($select);
    }

    /**
     * Add a message.
     *
     * @param int $quoteId
     * @param int $creatorType
     * @param int $creatorId
     * @param string $comment
     * @return int The id of the message.
     */
    public function addComment(int $quoteId, int $creatorType, int $creatorId, string $comment): int
    {
        $row = [
            'parent_id' => $quoteId,
            'creator_type' => $creatorType,
            'creator_id' => $creatorId,
            'comment' => $comment,
        ];
        $this->connection()->insert($this->table('negotiable_quote_comment'), $row);

        return (int) $this->connection()->lastInsertId($this->table('negotiable_quote_comment'));
    }

    /**
     * The messages of a quote, oldest first.
     *
     * @param int $quoteId
     * @return array<int, array<string, mixed>>
     */
    public function comments(int $quoteId): array
    {
        $select = $this->connection()->select()
            ->from($this->table('negotiable_quote_comment'))
            ->where('parent_id = ?', $quoteId)
            ->where('is_draft = ?', 0)
            ->order('entity_id');

        return $this->connection()->fetchAll($select);
    }

    /**
     * Record a file of a message.
     *
     * @param array<string,mixed> $row
     * @return void
     */
    public function addAttachment(array $row): void
    {
        $this->connection()->insert($this->table('negotiable_quote_comment_attachment'), $row);
    }

    /**
     * The files of a quote's messages.
     *
     * @param int $quoteId
     * @return array<int, array<string, mixed>>
     */
    public function attachments(int $quoteId): array
    {
        $select = $this->attachmentSelect()->where('c.parent_id = ?', $quoteId)->order('a.attachment_id');

        return $this->connection()->fetchAll($select);
    }

    /**
     * Files by their ids, each with the quote it belongs to.
     *
     * @param int[] $attachmentIds
     * @return array<int, array<string, mixed>>
     */
    public function attachmentsById(array $attachmentIds): array
    {
        if ($attachmentIds === []) {
            return [];
        }

        $select = $this->attachmentSelect()->where('a.attachment_id IN (?)', $attachmentIds);

        return $this->connection()->fetchAll($select);
    }

    /**
     * Put away the buyer's other carts, so that the quote can be the active one.
     *
     * @param int $customerId
     * @param int $quoteId
     * @return void
     */
    public function deactivateOtherCarts(int $customerId, int $quoteId): void
    {
        $where = ['customer_id = ?' => $customerId, 'entity_id <> ?' => $quoteId, 'is_active = ?' => 1];
        $this->connection()->update($this->table('quote'), ['is_active' => 0], $where);
    }

    /**
     * Open quotes whose date has passed.
     *
     * @param string $today
     * @return array<int, array<string, mixed>>
     */
    public function overdue(string $today): array
    {
        $finished = [Status::ORDERED, Status::EXPIRED, Status::DECLINED, Status::CLOSED];
        $select = $this->connection()->select()
            ->from($this->table('negotiable_quote'), ['quote_id', 'status'])
            ->where('expiration_period < ?', $today)
            ->where('expiration_period > ?', '1000-01-01')
            ->where('status NOT IN (?)', $finished);

        return $this->connection()->fetchAll($select);
    }

    /**
     * Quotes that end on or before a date and have had fewer reminders than this.
     *
     * @param string $date
     * @param string $today
     * @param int $reminder
     * @return int[]
     */
    public function endingBy(string $date, string $today, int $reminder): array
    {
        $finished = [Status::ORDERED, Status::EXPIRED, Status::DECLINED, Status::CLOSED];
        $select = $this->connection()->select()
            ->from($this->table('negotiable_quote'), ['quote_id'])
            ->where('expiration_period <= ?', $date)
            ->where('expiration_period >= ?', $today)
            ->where('status_email_notification < ?', $reminder)
            ->where('status NOT IN (?)', $finished);

        return array_map('intval', $this->connection()->fetchCol($select));
    }

    /**
     * The admin user who looks after a company.
     *
     * @param int $companyId
     * @return array{id: int, name: string, email: string}|null
     */
    public function salesRepresentative(int $companyId): ?array
    {
        $select = $this->connection()->select()
            ->from(['c' => $this->table('company')], [])
            ->join(
                ['u' => $this->table('admin_user')],
                'u.user_id = c.sales_representative_id',
                ['user_id', 'firstname', 'lastname', 'email']
            )
            ->where('c.entity_id = ?', $companyId);
        $row = $this->connection()->fetchRow($select);
        if (!$row) {
            return null;
        }

        return [
            'id' => (int) $row['user_id'],
            'name' => trim($row['firstname'] . ' ' . $row['lastname']),
            'email' => (string) $row['email'],
        ];
    }

    /**
     * Attachment rows joined to their message.
     *
     * @return \Magento\Framework\DB\Select
     */
    private function attachmentSelect()
    {
        return $this->connection()->select()
            ->from(['a' => $this->table('negotiable_quote_comment_attachment')])
            ->join(
                ['c' => $this->table('negotiable_quote_comment')],
                'c.entity_id = a.comment_id',
                ['parent_id']
            );
    }

    /**
     * The connection.
     *
     * @return \Magento\Framework\DB\Adapter\AdapterInterface
     */
    private function connection()
    {
        return $this->resource->getConnection();
    }

    /**
     * The real name of a table.
     *
     * @param string $name
     * @return string
     */
    private function table(string $name): string
    {
        return $this->resource->getTableName($name);
    }
}
