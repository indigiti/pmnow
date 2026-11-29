<?php require $viewRoot . '/components/header.php'; ?>
<div class="channels" aria-label="News channels">
  <?php foreach (['For You','Pune','PCMC','Traffic','Crime','Civic','Food','Sports'] as $i=>$channel): ?>
    <button class="chip <?= $i===0?'active':'' ?>" type="button" data-channel="<?= pm_e(strtolower(str_replace(' ','-',$channel))) ?>"><?= pm_e($channel) ?></button>
  <?php endforeach; ?>
</div>
<section class="news-edition-heading" aria-label="Today's Pune edition">
  <div><span class="pm-kicker">Your city. Your stories.</span><h1>Discover Pune, <em>today.</em></h1></div>
  <a href="<?=pm_e(pm_url('/area-map'))?>" class="news-map-link"><?=pm_icon('pin','sm')?> Area pulse <?=pm_icon('arrow-right','sm')?></a>
</section>
<?php $homePrefs=array_values(array_filter(array_merge($userState['user']['preferences']['areas']??[],$userState['user']['preferences']['channels']??[]))); ?>
<div class="personalization-strip"><span><b><?=!empty($latestEdition)?'Latest':'For You'?></b><?= empty($latestEdition)&&$homePrefs?' · '.pm_e(implode(' · ',array_slice($homePrefs,0,3))):' · Pune' ?></span><div class="personalization-links"><a href="<?=pm_e(pm_url(!empty($latestEdition)?'/':'/latest'))?>"><?=!empty($latestEdition)?'For You':'Latest'?></a><a href="<?=pm_e(pm_url('/utility'))?>">Pune Utility</a><a href="<?=pm_e(pm_url('/progress'))?>">Pune Progress</a><a href="<?=pm_e(pm_url('/ask-pune'))?>">Ask Pune</a><?php if(!empty($userState['user']['preferences']['areas'])): ?><a href="<?=pm_e(pm_url('/near-you'))?>">Near You</a><?php endif; ?><a href="<?=pm_e(pm_url('/profile'))?>">Tune My Pune</a></div></div>
<main id="feed" class="scroll withnav feed">
  <?php foreach ($stories as $i=>$story): $cardVariant=$i===0?'lead':($i<3?'standard':'compact'); require $viewRoot . '/components/story-card.php'; endforeach; unset($cardVariant); ?>
</main>
