<?php
pm_Context::init('toggle-litespeed');
try {
    $domain = pm_Session::getCurrentDomain();
    if (!$domain instanceof pm_Domain || (isset($_GET['id']) && (string) $domain->getId() !== $_GET['id'])) {
        throw new RuntimeException();
    }
    $status = $domain->hasHosting() ? Modules_ToggleLitespeed_Toggle::forDomain($domain) : null;
} catch (Throwable $e) {
    http_response_code(403);
    echo '<p>Selecione o site no Plesk para consultar a situação do LiteSpeed.</p>';
    return;
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <title>LiteSpeed</title>
  <link rel="stylesheet" href="<?= htmlspecialchars(pm_Context::getBaseUrl(), ENT_QUOTES, 'UTF-8') ?>css/status.css?v=1.6.1">
</head>
<body>
  <main id="ls-status">
    <h1>LiteSpeed em <?= htmlspecialchars($domain->getName(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <p>Configuração do proxy local · <strong><?= null === $status ? 'Não verificado' : ($status ? 'Ativado' : 'Desativado') ?></strong></p>
    <p>Somente consulta. Nenhum arquivo de hospedagem foi alterado.</p>
  </main>
</body>
</html>
