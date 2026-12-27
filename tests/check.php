<?php
// Dublês do SDK e sites descartáveis. Não exige um Plesk nem acesso a um vhost real.
require dirname(__DIR__) . '/plib/library/Toggle.php';
final class pm_Context {
    public static function init($id) {}
    public static function getBaseUrl() { return './'; }
}
final class pm_Client {
    public static function getAdmin() { return new self(); }
    public function getId() { return 1; }
    public function isAdmin() { return 'client' !== ($GLOBALS['role'] ?? ''); }
}
final class pm_Session {
    public static function getClient() { return new pm_Client(); }
    public static function getCurrentDomain() { return pm_Domain::$sites[0]; }
    public static function isImpersonated() { return 'switched' === ($GLOBALS['role'] ?? ''); }
}
final class pm_Domain {
    public static $sites = [];
    private $host;
    private $active;
    public function __construct($host,$active=true) { $this->host=$host; $this->active=$active; }
    public function getName() { return $this->host; }
    public function isActive() { return $this->active; }
    public function getId() { return 1; }
    public function hasHosting() { return true; }
    public function getVhostSystemPath() { return $GLOBALS['base'] . '/' . $this->host; }
    public static function getAllDomains() {
        if ('admin' !== $GLOBALS['role']) throw new LogicException('A consulta deve vir após o controle de acesso');
        return self::$sites;
    }
}
function check($ok, $label) {
    if (!$ok) throw new LogicException($label);
}
function renderLocal($file) {
    ob_start();
    require dirname(__DIR__).'/htdocs/'.$file;
    return ob_get_clean();
}
$base = sys_get_temp_dir().'/ls-test-'.bin2hex(random_bytes(9));
mkdir($base,0700);
$sites = ['azul.test','verde.test','sem-acesso.test','antigo.test','a<b>.test'];
foreach($sites as $host) pm_Domain::$sites[] = new pm_Domain($host, 'antigo.test' !== $host);
mkdir($base.'/azul.test/conf',0700,true);
mkdir($base.'/verde.test/conf',0700,true);
$on = $base.'/azul.test/conf/vhost.conf';
$off = $base.'/verde.test/conf/vhost.conf';
$directive = "  ProxyPass / http://127.0.0.1:1080/\n";
file_put_contents($on,$directive.'# exemplo-local');
file_put_contents($off,'#'.$directive);
try {
    foreach (['client','switched'] as $role) {
        check(false === strpos(renderLocal('homescreen.php'),'azul.test') && 403 === http_response_code(),'Somente administrador');
    }
    $role='admin';
    check(true === Modules_ToggleLitespeed_Toggle::forDomain(pm_Domain::$sites[0]),'Ativado');
    check(false === Modules_ToggleLitespeed_Toggle::forDomain(pm_Domain::$sites[1]),'Comentado');
    check(null === Modules_ToggleLitespeed_Toggle::forDomain(pm_Domain::$sites[2]),'Indisponível');
    check(null === Modules_ToggleLitespeed_Toggle::isEnabled($base.'/azul.test','verde.test'),'Outro domínio');
    $html=renderLocal('index.php');
    check(false !== strpos($html,'a&lt;b&gt;.test'),'Escape HTML');
    check(false !== strpos($html,'data-activity="inactive" data-state="unknown" hidden'),'Inativo oculto');
    $_GET=['action'=>'disable','id'=>'1'];
    $single=renderLocal('toggle.php');
    check(false !== strpos($single,'Ativado'),'Atalho antigo de consulta');
    check(false === strpos($html.$single,$base) && false === strpos($html.$single,'exemplo-local'),'Sem caminhos nem conteúdo de configuração');
    check($directive.'# exemplo-local' === file_get_contents($on),'Nenhuma escrita em GET');
    unlink($off);
    symlink($on,$off);
    check(null === Modules_ToggleLitespeed_Toggle::forDomain(pm_Domain::$sites[1]),'Sem links simbólicos');
    if (in_array('--html',$argv,true)) echo $html;
    else echo "11 verificações do inventário local OK.\n";
} finally {
    unlink($off);
    unlink($on);
    foreach(['azul.test','verde.test'] as $host) {
        rmdir($base.'/'.$host.'/conf');
        rmdir($base.'/'.$host);
    }
    rmdir($base);
}
