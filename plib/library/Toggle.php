<?php
/**
 * Lógica de toggle do LiteSpeed
 */
class Modules_ToggleLitespeed_Toggle
{
    public static function forDomain(pm_Domain $domain)
    {
        try {
            return self::isEnabled($domain->getVhostSystemPath(), $domain->getName());
        } catch (Throwable $e) {
            return null;
        }
    }

    // A leitura nunca exibe caminhos, trechos da configuração ou conteúdo de outros vhosts.
    public static function isEnabled($vhost, $domain)
    {
        $base = rtrim((string) $vhost, '/');
        if ('' === $base || '/' !== $base[0] || basename($base) !== $domain || realpath($base) !== $base) {
            return null;
        }
        $dir = $base . '/conf';
        if (is_link($dir) || !is_dir($dir) || !is_readable($dir)) {
            return null;
        }
        $path = $dir . '/vhost.conf';
        if (is_link($path)) {
            return null;
        }
        if (!file_exists($path)) {
            return false;
        }
        if (!is_file($path) || !is_readable($path)) {
            return null;
        }
        $config = @file_get_contents($path, false, null, 0, 1048577);
        if (false === $config || strlen($config) > 1048576) {
            return null;
        }

        return 1 === preg_match('~^[\t ]*ProxyPass[\t ]+/[\t ]+http://127\.0\.0\.1:1080/[\t ]*\r?$~mi', $config);
    }

    public static function apply($vhost, $domain, $enable)
    {
        // $path = "/var/www/vhosts/{$domain}/conf/vhost.conf";
        $path = "{$vhost}/conf/vhost.conf";

        if (file_exists($path)) {
            copy($path, "{$path}.bak");
        }

        if ($enable) {
            $content = <<<CONF
<IfModule mod_proxy.c>
  ProxyPass / http://127.0.0.1:1080/
  ProxyPassReverse / http://127.0.0.1:1080/
</IfModule>
CONF;
            file_put_contents($path, $content, LOCK_EX);
        } else {
            @unlink($path);
        }

        // reconfigura via CLI do Plesk
        try {
            \pm_ApiCli::callSbin('httpdmng', ['--reconfigure-domain', $domain], \pm_ApiCli::RESULT_FULL);
        } catch (\pm_Exception $e) {
            throw new \RuntimeException("httpdmng falhou: " . $e->getMessage());
        }
    }
}
