<?php
pm_Context::init('toggle-litespeed');

try {
    $user = pm_Session::getClient();
    $allowed = !pm_Session::isImpersonated() && $user->isAdmin()
        && (int) $user->getId() === (int) pm_Client::getAdmin()->getId();
} catch (Throwable $e) {
    $allowed = false;
}
if (!$allowed) {
    http_response_code(403);
    echo '<p>Acesso restrito ao administrador do servidor.</p>';
    return;
}

$items = [];
foreach (pm_Domain::getAllDomains() as $domain) {
    $active = $domain->isActive();
    $status = $domain->hasHosting() ? Modules_ToggleLitespeed_Toggle::forDomain($domain) : null;
    $items[] = [
        'name' => $domain->getName(),
        'active' => $active,
        'state' => null === $status ? 'unknown' : ($status ? 'on' : 'off'),
    ];
}
$states = ['all' => 'Todos', 'on' => 'Ativado', 'off' => 'Desativado', 'unknown' => 'Não verificado'];
$escape = static function ($text) { return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$assets = $escape(pm_Context::getBaseUrl());
?>
<!doctype html>
<html lang="pt-BR"><head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>LiteSpeed por domínio</title>
<link rel="stylesheet" href="<?= $assets ?>css/status.css?v=1.6.1">
<script src="<?= $assets ?>status.js?v=1.6.1" defer></script>
</head><body>
<main id="ls-status">
  <h1>LiteSpeed por domínio</h1>
  <p>Consulte a configuração local do proxy. A lista abre com os sites ativos.</p>
  <div class="ls-controls" hidden>
    <div class="ls-cards" role="group" aria-label="Filtrar por situação do LiteSpeed">
      <?php foreach ($states as $key => $label): ?>
      <button type="button" data-filter="<?= $key ?>" aria-pressed="<?= $key === 'all' ? 'true' : 'false' ?>">
        <strong>0</strong> <?= $label ?>
      </button>
      <?php endforeach ?>
    </div>
    <div class="ls-tools">
      <input type="search" placeholder="Buscar domínio" aria-label="Buscar domínio">
      <select aria-label="Estado do site">
        <option value="active">Somente ativos</option>
        <option value="inactive">Somente inativos</option>
        <option value="all">Todos os sites</option>
      </select>
      <button type="button" data-copy disabled>Copiar lista</button>
    </div>
    <p role="status"></p>
  </div>
  <table>
    <thead><tr><th scope="col">Domínio</th><th scope="col">LiteSpeed</th></tr></thead>
    <tbody>
    <?php foreach ($items as $item): ?>
      <tr data-activity="<?= $item['active'] ? 'active' : 'inactive' ?>" data-state="<?= $item['state'] ?>"<?= $item['active'] ? '' : ' hidden' ?>>
        <th scope="row"><span><?= $escape($item['name']) ?></span><?= $item['active'] ? '' : ' · Site inativo' ?></th>
        <td><?= $states[$item['state']] ?></td>
      </tr>
    <?php endforeach ?>
    </tbody>
  </table>
  <p>“Não verificado” indica que o arquivo de configuração não pôde ser consultado ou que o site está sem hospedagem local.</p>
</main>
</body></html>
