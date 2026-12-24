<?php
/**
 * Barre de déboggage MabDJULU — style CodeIgniter 4.
 *
 * Variables attendues :
 *   $elapsed, $queries, $memUsed, $memPeak, $route, $method, $uri,
 *   $isHtmx, $m (métriques), $tabsHtml (onglets), $panelsHtml (contenus).
 */
$nonce = bin2hex(random_bytes(8));
$route = $route ?? '';
$method = $method ?? '';
$uri = $uri ?? '';
$elapsed = $elapsed ?? 0;
$queries = $queries ?? 0;
$memUsed = $memUsed ?? 0;
$isHtmx = $isHtmx ?? false;
$tabsHtml = $tabsHtml ?? '';
$panelsHtml = $panelsHtml ?? '';
?>
<!-- ═══════ MabDJULU Debug Toolbar ═══════ -->
<div id="mab-debug-toolbar" style="position:fixed;bottom:0;left:0;right:0;z-index:99999;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;">

  <!-- Barre résumée -->
  <div id="mab-debug-toggle" style="background:#1b2a4a;color:#fff;padding:4px 12px;font-size:11px;cursor:pointer;display:flex;align-items:center;gap:14px;border-top:2px solid #e67e22;user-select:none;flex-wrap:wrap;">
    <span style="font-weight:700;color:#e67e22;font-size:12px;"><i class="fa fa-bug"></i> DEBUG</span>
    <span style="color:#93c5fd;"><i class="fa fa-route"></i> <?= htmlspecialchars($route); ?></span>
    <span style="color:#a5b4fc;"><?= $method; ?> <?= htmlspecialchars(mb_substr($uri, 0, 50)); ?></span>
    <span style="color:<?= $elapsed > 100 ? '#f87171' : ($elapsed > 50 ? '#fbbf24' : '#34d399'); ?>;"><i class="fa fa-clock"></i> <?= $elapsed; ?>ms</span>
    <span style="color:#93c5fd;"><i class="fa fa-database"></i> <?= $queries; ?> SQL</span>
    <span style="color:#a5b4fc;"><i class="fa fa-memory"></i> <?= $memUsed; ?>MB</span>
    <?= $isHtmx ? '<span style="color:#34d399;"><i class="fa fa-bolt"></i> htmx</span>' : ''; ?>
    <span style="color:#6b7280;margin-left:auto;font-size:10px;">Ctrl+Shift+D ▾</span>
  </div>

  <!-- Panneau détaillé -->
  <div id="mab-debug-panel" style="display:none;background:#0f172a;color:#e2e8f0;max-height:45vh;overflow-y:auto;border-top:1px solid #334155;font-size:12px;">

    <!-- Onglets (injectés par DebugToolbarCollector) -->
    <div style="display:flex;background:#1e293b;border-bottom:1px solid #334155;padding:0;overflow-x:auto;" id="mab-debug-tabs">
      <?= $tabsHtml ?>
    </div>

    <!-- Contenus des onglets (injectés par DebugToolbarCollector) -->
    <?= $panelsHtml ?>

  </div>
</div>

<!-- JS du toolbar + raccourci Ctrl+Shift+D -->
<script nonce="<?= $nonce; ?>">
(function(){
  var toggle = document.getElementById('mab-debug-toggle');
  var panel = document.getElementById('mab-debug-panel');

  // Toggle panneau
  if(toggle && panel){
    toggle.addEventListener('click', function(){
      panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
    });
  }

  // Onglets dynamiques
  function initTabs(){
    document.querySelectorAll('.mab-debug-tab').forEach(function(tab){
      tab.addEventListener('click', function(){
        document.querySelectorAll('.mab-debug-tab').forEach(function(t){ t.style.color = '#94a3b8'; t.style.borderBottom = '2px solid transparent'; });
        document.querySelectorAll('.mab-debug-content').forEach(function(c){ c.style.display = 'none'; });
        tab.style.color = '#93c5fd';
        tab.style.borderBottom = '2px solid #e67e22';
        var target = document.getElementById(tab.getAttribute('data-panel'));
        if(target) target.style.display = 'block';
      });
    });
  }
  initTabs();

  // Raccourci Ctrl+Shift+D
  document.addEventListener('keydown', function(e){
    if(e.ctrlKey && e.shiftKey && e.code === 'KeyD'){
      e.preventDefault();
      if(panel){
        panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
      }
    }
  });

  // Re-init tabs si le panel change (htmx)
  if(typeof htmx !== 'undefined'){
    document.body.addEventListener('htmx:afterSwap', function(){ initTabs(); });
  }
})();
</script>
