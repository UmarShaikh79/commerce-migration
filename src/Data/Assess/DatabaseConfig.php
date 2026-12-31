<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Assess;

use CommerceMigration\Data\AbstractData;

/**
 * How to reach the database copy.
 */
final class DatabaseConfig extends AbstractData
{
    private const HOST = 'host';
    private const PORT = 'port';
    private const SOCKET = 'socket';
    private const DATABASE = 'database';
    private const USER = 'user';
    private const PASSWORD = 'password';
    private const TABLE_PREFIX = 'table_prefix';

    /**
     * @return string|null
     */
    public function getHost(): ?string
    {
        return $this->get(self::HOST);
    }

    /**
     * @param string $host
     * @return self
     */
    public function setHost(string $host): self
    {
        $this->set(self::HOST, $host);

        return $this;
    }

    /**
     * @return int|null
     */
    public function getPort(): ?int
    {
        return $this->get(self::PORT);
    }

    /**
     * @param int $port
     * @return self
     */
    public function setPort(int $port): self
    {
        $this->set(self::PORT, $port);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getSocket(): ?string
    {
        return $this->get(self::SOCKET);
    }

    /**
     * @param string $socket
     * @return self
     */
    public function setSocket(string $socket): self
    {
        $this->set(self::SOCKET, $socket);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getDatabase(): ?string
    {
        return $this->get(self::DATABASE);
    }

    /**
     * @param string $database
     * @return self
     */
    public function setDatabase(string $database): self
    {
        $this->set(self::DATABASE, $database);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getUser(): ?string
    {
        return $this->get(self::USER);
    }

    /**
     * @param string $user
     * @return self
     */
    public function setUser(string $user): self
    {
        $this->set(self::USER, $user);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getPassword(): ?string
    {
        return $this->get(self::PASSWORD);
    }

    /**
     * @param string $password
     * @return self
     */
    public function setPassword(string $password): self
    {
        $this->set(self::PASSWORD, $password);

        return $this;
    }

    /**
     * @return string|null
     */
    public function getTablePrefix(): ?string
    {
        return $this->get(self::TABLE_PREFIX);
    }

    /**
     * @param string $tablePrefix
     * @return self
     */
    public function setTablePrefix(string $tablePrefix): self
    {
        $this->set(self::TABLE_PREFIX, $tablePrefix);

        return $this;
    }
}
