<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

/**
 * Modules keep logins of outside systems in their own tables. On a test copy an encrypted one is emptied, and
 * so is the server it would be used on. Sign-in tables of the store itself are left alone.
 */
class TableSecretRule
{
    public const SECRET = 'secret';
    public const DESTINATION = 'destination';

    private string $secretColumns;

    private string $destinationColumns;

    private string $keptTables;

    /**
     * @param string $secretColumns Pattern of a column that holds a password or token.
     * @param string $destinationColumns Pattern of a column that names an outside server.
     * @param string $keptTables Pattern of the tables the store signs people in with.
     */
    public function __construct(string $secretColumns, string $destinationColumns, string $keptTables)
    {
        $this->secretColumns = $secretColumns;
        $this->destinationColumns = $destinationColumns;
        $this->keptTables = $keptTables;
    }

    /**
     * A server is emptied only in a table that also holds a login.
     *
     * @param array<string, string[]> $tables Text column names, by table.
     * @return array<int, array{table: string, column: string, kind: string}>
     */
    public function places(array $tables): array
    {
        $places = [];
        foreach ($tables as $table => $columns) {
            if (preg_match($this->keptTables, $table) === 1) {
                continue;
            }

            $secrets = array_values(preg_grep($this->secretColumns, $columns) ?: []);
            if ($secrets === []) {
                continue;
            }

            foreach ($secrets as $column) {
                $places[] = ['table' => $table, 'column' => $column, 'kind' => self::SECRET];
            }

            foreach (array_diff(preg_grep($this->destinationColumns, $columns) ?: [], $secrets) as $column) {
                $places[] = ['table' => $table, 'column' => $column, 'kind' => self::DESTINATION];
            }
        }

        return $places;
    }
}
