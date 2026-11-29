<header class="watch-top" aria-label="Pune Mirror Watch header">
  <b>PUNE MIRROR <span>NOW</span></b>
  <a class="iconbtn" href="<?=pm_e(pm_url('/'))?>" aria-label="Back to Pune Mirror home"><?=pm_icon('arrow-left')?></a>
</header>
<main class="watch-page" aria-label="Pune Watch">
  <header class="watch-intro">
    <div>
      <span class="pm-kicker">PUNE MIRROR NOW · VISUAL UPDATES</span>
      <h1>Watch Pune</h1>
      <p>Quick visual reports and stories from across the city.</p>
    </div>
    <div class="watch-count"><strong><?=count($reels)?></strong><span><?=count($reels)===1?'story':'stories'?></span></div>
  </header>
  <?php if (!$reels): ?>
    <div class="watch-empty" role="status">
      <strong>No visual stories yet</strong>
      <p>New visual updates will appear here when they are published.</p>
      <a class="watch-read" href="<?=pm_e(pm_url('/'))?>">Browse latest Pune news <?=pm_icon('arrow-right','sm')?></a>
    </div>
  <?php else: ?>
    <section class="reels" aria-label="Visual stories">
      <?php foreach($reels as $index=>$story):
        $videoMedia=null; $imageMedia=null; $thumbnailMedia=null;
        foreach(($story['media']??[]) as $candidate){
          $mediaType=(string)($candidate['type']??'');
          if($mediaType==='video' && $videoMedia===null)$videoMedia=$candidate;
          elseif($mediaType==='image' && $imageMedia===null)$imageMedia=$candidate;
          elseif($mediaType==='thumbnail' && $thumbnailMedia===null)$thumbnailMedia=$candidate;
        }
        $m=$videoMedia??$imageMedia??$thumbnailMedia;
        $poster=$imageMedia??$thumbnailMedia;
        $isVideo=$videoMedia!==null;
        $saved=in_array($story['id'],$userState['bookmark_story_ids']??[],true);
        $path=pm_story_path($story);
      ?>
      <article class="reel<?= $isVideo?' has-video':'' ?>" data-reel data-media-type="<?=pm_e((string)($m['type']??'none'))?>" data-reel-index="<?= (int)$index ?>">
        <?php if($isVideo): ?>
          <video
            class="reel-media"
            src="<?=pm_e(pm_media($m))?>"
            <?php if($poster): ?>poster="<?=pm_e(pm_media($poster))?>"<?php endif; ?>
            controls
            playsinline
            preload="metadata"
            aria-label="Video story: <?=pm_e($story['headline']??'Pune visual news update')?>"
          ></video>
        <?php elseif($m): ?>
          <img
            class="reel-media"
            src="<?= pm_e(pm_media($m)) ?>"
            alt="<?=pm_e($story['headline']??'Pune visual news update')?>"
            loading="<?= $index===0?'eager':'lazy' ?>"
            fetchpriority="<?= $index===0?'high':'auto' ?>"
            decoding="async"
            draggable="false"
          >
        <?php else: ?>
          <div class="reel-media reel-media-fallback" role="img" aria-label="Visual preview unavailable"></div>
        <?php endif; ?>
        <div class="reel-copy">
          <span class="flag"><?=pm_e($story['categories'][0]['name']??'PUNE NOW')?></span><?php if(!empty($story['is_sample'])): require $viewRoot.'/components/sample-badge.php'; endif; ?>
          <h2><?= pm_e($story['headline']) ?></h2>
          <p><?= pm_e($story['deck']??'') ?></p>
          <small class="reel-meta"><?=pm_icon('pin','sm')?> <?= pm_e($story['locations'][0]['name']??'Pune') ?> · <?= pm_e($story['author']??'Pune Mirror Desk') ?></small>
          <a class="watch-read" href="<?=pm_e($path)?>">Read full story <?=pm_icon('arrow-right','sm')?></a>
        </div>
        <div class="reel-actions" role="group" aria-label="Story actions">
          <button type="button" data-share-url="<?=pm_e($path)?>" data-share-title="<?=pm_e($story['headline'])?>" aria-label="Share story: <?=pm_e($story['headline'])?>"><?=pm_icon('share')?></button>
          <button type="button" class="<?= $saved?'on':'' ?>" data-bookmark="<?= pm_e($story['id']) ?>" aria-label="<?= $saved?'Remove bookmark':'Save story' ?>: <?=pm_e($story['headline'])?>"><?=pm_icon('bookmark')?></button>
        </div>
      </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</main>
<nav class="bottomnav watch-nav" aria-label="Watch navigation"><a class="navitem" href="<?=pm_e(pm_url('/'))?>"><?=pm_icon('home')?><span>Home</span></a><a class="navitem" href="<?=pm_e(pm_url('/explore'))?>"><?=pm_icon('search')?><span>Explore</span></a><span class="navitem active" aria-current="page"><?=pm_icon('play')?><span>Watch</span></span><a class="navitem" href="<?=pm_e(pm_url('/utility'))?>"><?=pm_icon('grid')?><span>Utility</span></a><a class="navitem" href="<?=pm_e(pm_url('/notifications'))?>"><?=pm_icon('bell')?><span>Alerts</span></a><a class="navitem" href="<?=pm_e(pm_url('/profile'))?>"><?=pm_icon('user')?><span>My Pune</span></a></nav>
