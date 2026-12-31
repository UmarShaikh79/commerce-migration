<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Safety;

/**
 * Lists the modules whose code sends mail or connects to other servers by itself. The settings of a test copy
 * cannot stop these, so a person has to know which they are.
 */
class OutsideCallScanner
{
    private const SIGNS = [
        'sends mail by itself' => '/(?<![\w>:$])mail\s*\(|\bPHPMailer\b|\bSwift_Mailer\b/',
        'calls web addresses' => '/\bcurl_init\s*\(|\bGuzzleHttp\\\\Client\b|\bnew\s+\\\\?SoapClient\b/',
        'connects to servers' => '/\b(fsockopen|stream_socket_client|ftp_connect|ftp_ssl_connect|ssh2_connect)\s*\(/',
    ];

    /**
     * @param string $projectDir The test project.
     * @return string[] One line per module: its folder and what its code does.
     */
    public function scan(string $projectDir): array
    {
        $lines = [];
        foreach (['app/code/*/*', 'vendor/*/*'] as $pattern) {
            foreach (glob($projectDir . '/' . $pattern, GLOB_ONLYDIR) ?: [] as $module) {
                $name = substr($module, strlen($projectDir) + 1);
                if (str_starts_with($name, 'vendor/magento/') || !is_file($module . '/etc/module.xml')) {
                    continue;
                }

                $found = $this->signs($module);
                if ($found !== []) {
                    $lines[] = $name . ': ' . implode(', ', $found);
                }
            }
        }

        return $lines;
    }

    /**
     * @return string[]
     */
    private function signs(string $module): array
    {
        $found = [];
        $folder = new \RecursiveDirectoryIterator($module, \FilesystemIterator::SKIP_DOTS);
        foreach (new \RecursiveIteratorIterator($folder) as $file) {
            $path = substr($file->getPathname(), strlen($module));
            if ($file->getExtension() !== 'php' || str_contains($path, '/Test')) {
                continue;
            }

            $code = (string) file_get_contents($file->getPathname());
            foreach (self::SIGNS as $what => $sign) {
                if (preg_match($sign, $code) === 1) {
                    $found[$what] = $what;
                }
            }
        }

        return array_values($found);
    }
}
