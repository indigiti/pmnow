<?php require $viewRoot.'/components/header.php'; ?>
<main class="scroll withnav">
<section class="area-pulse-intro"><span class="pm-kicker">Civic intelligence</span><h1>Pune <em>Progress</em></h1><p>Source-linked infrastructure records, reviewed by the newsroom. No inferred completion percentages.</p></section>
<section class="sect"><div class="secttitle"><h2>Project tracker</h2><span><?=count($projects)?> projects</span></div>
<?php if(!$projects): ?><p class="empty">No verified project records have been published yet.</p><?php endif; ?>
<?php foreach($projects as $p): ?><article class="utility-card" style="margin:12px;padding:18px"><span class="flag"><?=pm_e($p['stage'])?></span><h2><?=pm_e($p['title'])?></h2><p><?=pm_e($p['authority'].' · '.$p['area'])?></p><p><?=pm_e($p['summary'])?></p><p><?=pm_e($p['freshness'])?> · Reviewed <?=pm_e($p['verified_at'])?></p><?php if($p['budget']): ?><p>Budget: <?=pm_e($p['budget'])?></p><?php endif; ?><?php if($p['deadline']): ?><p>Reported deadline: <?=pm_e($p['deadline'])?></p><?php endif; ?><a class="btn outline" href="<?=pm_e($p['source_url'])?>" rel="noopener noreferrer">View evidence</a></article><?php endforeach; ?>
</section><section class="sect"><h2>Official source directory</h2><?php foreach($sources as $s): ?><p><a href="<?=pm_e($s['url'])?>" rel="noopener noreferrer"><?=pm_e($s['name'])?> ↗</a></p><?php endforeach; ?><p class="pm-muted">Directory links are not a claim of continuous live synchronization.</p></section>
</main>
