import gsap from 'gsap';
window.gsap = gsap;
(() => {
  const $ = (s, r=document) => r.querySelector(s);
  const $$ = (s, r=document) => [...r.querySelectorAll(s)];
  const toastEl = $('#toast');
  const toast = (msg) => {
    if (!toastEl) return;
    toastEl.textContent = msg;
    toastEl.classList.add('show');
    clearTimeout(window.__pmToast);
    window.__pmToast = setTimeout(() => toastEl.classList.remove('show'), 1700);
  };
  const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
  const base = () => document.querySelector('meta[name="app-base-path"]')?.content || '';
  const urlFor = (path='') => {
    if (/^https?:\/\//i.test(path)) return path;
    const b=base();
    const normalized=path.startsWith('/')?path:`/${path}`;
    if(b&&(normalized===b||normalized.startsWith(`${b}/`)))return normalized;
    return `${b}${normalized}`;
  };
  const api = async (url, options={}) => {
    const headers={'Accept':'application/json','Content-Type':'application/json',...(options.headers||{})};
    if ((options.method||'GET').toUpperCase() !== 'GET') headers['X-CSRF-Token']=csrf();
    const res = await fetch(urlFor(url), {...options, headers});
    const json = await res.json().catch(()=>({data:null,errors:[{message:'Invalid response'}]}));
    if (!res.ok) throw new Error(json.errors?.[0]?.message || `Request failed (${res.status})`);
    return json.data;
  };
  const esc = (v='') => String(v).replace(/[&<>'"]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)')?.matches ?? false;
  const scrollBehavior = reducedMotion ? 'auto' : 'smooth';
  const analyticsTrack=(event,properties={})=>fetch(urlFor('/api/v1/analytics/events'),{
    method:'POST',
    headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-Token':csrf()},
    body:JSON.stringify({event,properties}),
    keepalive:true
  }).catch(()=>{});
  analyticsTrack('page_view',{path:location.pathname,referrer:document.referrer||''});

  document.addEventListener('click', async (e) => {
    const back = e.target.closest('[data-back]');
    if (back) { e.preventDefault(); history.back(); return; }

    const t = e.target.closest('[data-toast]');
    if (t) { e.preventDefault(); toast(t.dataset.toast || 'Done'); }

    const save = e.target.closest('[data-bookmark]');
    if (save) {
      e.preventDefault();
      try {
        const data = await api(`/api/v1/stories/${save.dataset.bookmark}/bookmark`, {method:'POST', body:'{}'});
        $$(`[data-bookmark="${save.dataset.bookmark}"]`).forEach(b => {
          b.classList.toggle('on', data.bookmarked);
          b.setAttribute('aria-label', data.bookmarked ? 'Remove bookmark' : 'Save story');
          const label = b.querySelector('span');
          if (label) label.textContent = data.bookmarked ? 'Saved' : 'Save';
        });
        analyticsTrack('bookmark',{story_id:save.dataset.bookmark,active:!!data.bookmarked});
        toast(data.bookmarked ? 'Saved to My Pune' : 'Removed from saved');
      } catch(err) { toast(err.message); }
    }

    const follow = e.target.closest('[data-follow]');
    if (follow) {
      e.preventDefault();
      try {
        const data = await api(`/api/v1/stories/${follow.dataset.follow}/follow`, {method:'POST', body:'{}'});
        $$(`[data-follow="${follow.dataset.follow}"]`).forEach(b => {
          b.classList.toggle('on', data.followed);
          const label=b.querySelector('span');
          if(label) label.textContent=data.followed?'Following':(b.dataset.followLabel||'Follow');
        });
        analyticsTrack('follow',{story_id:follow.dataset.follow,active:!!data.followed});
        toast(data.followed ? 'You are following this story' : 'Story unfollowed');
      } catch(err) { toast(err.message); }
    }

    const utilityFollow=e.target.closest('[data-utility-follow]');
    if(utilityFollow){
      e.preventDefault();
      utilityFollow.disabled=true;
      try{
        const data=await api(`/api/v1/utility/entities/${utilityFollow.dataset.utilityFollow}/follow`,{method:'POST',body:'{}'});
        $$('[data-utility-follow="'+utilityFollow.dataset.utilityFollow+'"]').forEach(button=>{
          button.classList.toggle('on',data.followed);
          const label=button.querySelector('span');if(label)label.textContent=data.followed?'Following':'Follow';
        });
        analyticsTrack('utility_follow',{entity_id:utilityFollow.dataset.utilityFollow,active:!!data.followed});
        toast(data.followed?'Utility alerts enabled':'Utility alerts removed');
      }catch(err){toast(err.message);}finally{utilityFollow.disabled=false;}
      return;
    }

    const channel = e.target.closest('[data-channel]');
    if (channel) {
      $$('.channels .chip').forEach(b=>b.classList.remove('active'));
      channel.classList.add('active');
      const q = channel.dataset.channel.replaceAll('-', ' ');
      $$('#feed .story').forEach((card) => {
        const haystack=(card.dataset.filter||'').toLowerCase();
        card.style.display = (q === 'for you' || q === 'pune' || haystack.includes(q)) ? '' : 'none';
      });
      toast(`${channel.textContent.trim()} feed`);
    }

    const share = e.target.closest('[data-share-url]');
    if (share) {
      e.preventDefault();
      const absolute = new URL(share.dataset.shareUrl || '/', location.origin).href;
      const title = share.dataset.shareTitle || document.title;
      analyticsTrack('share',{path:share.dataset.shareUrl||location.pathname});
      try {
        if (navigator.share) {
          await navigator.share({title, url:absolute});
        } else if (navigator.clipboard?.writeText) {
          await navigator.clipboard.writeText(absolute);
          toast('Link copied');
        } else {
          toast('Share unavailable');
        }
      } catch(err) {
        if (err?.name !== 'AbortError') toast('Could not share');
      }
      return;
    }

    const topic = e.target.closest('[data-topic]');
    if (topic) {
      e.preventDefault();
      const q = topic.dataset.topic;
      location.href = urlFor(`/explore?q=${encodeURIComponent(q)}`);
    }

    const area = e.target.closest('[data-area]');
    if (area) {
      e.preventDefault();
      location.href = urlFor(`/explore?q=${encodeURIComponent(area.dataset.area)}`);
    }

    const demo = e.target.closest('[data-live-demo]');
    if (demo) {
      e.preventDefault();
      try {
        const row = await api(`/api/v1/live/${demo.dataset.liveDemo}/demo-update`, {method:'POST', body:'{}'});
        insertLive(row, true);
      } catch(err) { toast(err.message); }
    }

    const jump = e.target.closest('[data-jump-latest]');
    if (jump) { document.querySelector('#developingTimeline .live-card')?.scrollIntoView({behavior:scrollBehavior, block:'center'}); }
  });

  // Explore search: live API results without a full page refresh.
  const searchForm = $('[data-search-form]');
  if (searchForm) {
    const input = searchForm.querySelector('input[name=q]');
    const params = new URLSearchParams(location.search);
    if (params.get('q')) { input.value=params.get('q'); setTimeout(()=>searchForm.requestSubmit(),50); }
    searchForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const q = input.value.trim(); if (!q) return;
      analyticsTrack('search',{q});
      const box = $('#searchResults'); box.hidden=false; box.innerHTML='<div class="skeleton" style="height:90px;border-radius:14px"></div>';
      try {
        const rows = await api(`/api/v1/search?q=${encodeURIComponent(q)}`);
        box.innerHTML = `<div class="secttitle"><h2>Search results</h2><span class="link">${rows.length}</span></div>` + (rows.length ? rows.map(s => {
          const m=s.media?.[0]?.url || '/media/home_rain.jpg';
          const path=s.path || `/story/${s.id}`;
          return `<a class="saved-row" href="${urlFor(path)}"><img src="${esc(urlFor(m))}" alt=""><div><small>${esc(s.categories?.[0]?.name||'Pune')}</small><h3>${esc(s.headline)}</h3><small>⌖ ${esc(s.locations?.[0]?.name||'Pune')}</small></div></a>`;
        }).join('') : '<div class="empty">No matching stories in the local file index.</div>');
        box.scrollIntoView({behavior:scrollBehavior,block:'start'});
      } catch(err) { box.innerHTML=`<div class="empty">${esc(err.message)}</div>`; }
    });
  }

  const storyCards=$$('[data-story-id]');
  if('IntersectionObserver' in window && storyCards.length){
    const seen=new Set();
    const io=new IntersectionObserver(entries=>entries.forEach(entry=>{
      if(!entry.isIntersecting||entry.intersectionRatio<.6)return;
      const id=entry.target.dataset.storyId;if(!id||seen.has(id))return;
      seen.add(id);analyticsTrack('story_impression',{story_id:id,path:location.pathname});io.unobserve(entry.target);
    }),{threshold:[.6]});
    storyCards.forEach(card=>io.observe(card));
  }

  // Progressive reveal: content remains visible when motion is reduced or IO is unavailable.
  if(!reducedMotion && 'IntersectionObserver' in window){
    const revealNodes=$$('.story.compact,.trend,.topic,.utility-card,.area-directory-item');
    revealNodes.forEach(node=>node.classList.add('pm-reveal-pending'));
    const revealObserver=new IntersectionObserver(entries=>{
      entries.forEach(entry=>{
        if(!entry.isIntersecting)return;
        entry.target.classList.add('pm-revealed');
        entry.target.classList.remove('pm-reveal-pending');
        revealObserver.unobserve(entry.target);
      });
    },{rootMargin:'0px 0px -36px 0px',threshold:.06});
    revealNodes.forEach(node=>revealObserver.observe(node));
  }

  const prefForm=$('[data-preferences]');
  if(prefForm){
    prefForm.addEventListener('submit',async(e)=>{
      e.preventDefault();
      const areas=$$('input[name="areas"]:checked',prefForm).map(x=>x.value);
      const channels=$$('input[name="channels"]:checked',prefForm).map(x=>x.value);
      const status=$('[data-preference-status]',prefForm);
      if(status)status.textContent='Saving…';
      try{
        const behavioral_personalization=Boolean(prefForm.querySelector('[name="behavioral_personalization"]')?.checked);
        await api('/api/v1/me/preferences',{method:'PATCH',body:JSON.stringify({areas,channels,behavioral_personalization})});
        if(status)status.textContent='Saved';
        toast('My Pune updated');
      }catch(err){
        if(status)status.textContent='Could not save';
        toast(err.message);
      }
    });
  }

  // Neighbourhood map: selection highlights the same area in the schematic
  // locator and the report list. Pins never represent live congestion speeds.
  const resetReading=document.querySelector('[data-reset-reading]');
  resetReading?.addEventListener('click',async()=>{
    const status=document.querySelector('[data-preference-status]');
    resetReading.disabled=true;
    try{
      await api('/api/v1/me/preferences',{method:'PATCH',body:JSON.stringify({reset_reading_interests:true})});
      if(status)status.textContent='Reading recommendations reset';
    }catch(err){if(status)status.textContent=err.message;}
    finally{resetReading.disabled=false;}
  });

  const pulseMap=$('[data-area-map]');
  if(pulseMap){
    const layer=pulseMap.querySelector('[data-street-map-layer]');
    const toggle=document.querySelector('[data-load-street-map]');
    const attribution=document.querySelector('[data-map-attribution]');
    const providerStatus=document.querySelector('[data-map-provider-status]');
    const pins=[...pulseMap.querySelectorAll('[data-map-area]')];
    const original=pins.map(pin=>[pin.style.getPropertyValue('--pin-x'),pin.style.getPropertyValue('--pin-y')]);
    // Web Mercator projection; only tiles intersecting this Pune-area viewport are requested.
    const project=(lat,lon,z)=>{
      const n=2**z,rad=Math.max(-85.0511,Math.min(85.0511,lat))*Math.PI/180;
      return [(lon+180)/360*n,(1-Math.asinh(Math.tan(rad))/Math.PI)/2*n];
    };
    let streetEnabled=false,loaded=false;
    const showStreet=(active)=>{
      streetEnabled=active;
      layer.hidden=!active;attribution.hidden=!active;
      pulseMap.classList.toggle('has-street-map',active);
      toggle.setAttribute('aria-pressed',String(active));
      toggle.textContent=active?'Show schematic':'Show street map';
      pins.forEach((pin,i)=>{
        const [x,y]=active?[pin.dataset.streetX,pin.dataset.streetY]:original[i];
        pin.style.setProperty('--pin-x',x);pin.style.setProperty('--pin-y',y);
      });
      providerStatus.textContent=active?'Street map · published news by approximate neighbourhood.':'Schematic map · select a neighbourhood to see its reporting.';
    };
    toggle?.addEventListener('click',async()=>{
      if(streetEnabled||loaded){showStreet(!streetEnabled);return;}
      toggle.disabled=true;providerStatus.textContent='Loading street map…';
      const z=pulseMap.clientWidth>520?12:11;
      const [left,top]=project(18.67,73.71,z),[right,bottom]=project(18.43,73.95,z);
      const w=right-left,h=bottom-top;
      const images=[];
      try{
        for(let x=Math.floor(left);x<Math.ceil(right);x++)for(let y=Math.floor(top);y<Math.ceil(bottom);y++){
          const img=document.createElement('img');
          img.alt='';img.setAttribute('aria-hidden','true');img.referrerPolicy='strict-origin-when-cross-origin';
          img.style.left=((x-left)/w*100)+'%';img.style.top=((y-top)/h*100)+'%';
          img.style.width=(100/w+.03)+'%';img.style.height=(100/h+.03)+'%';
          images.push(new Promise((resolve,reject)=>{
            const timer=setTimeout(()=>reject(new Error('Map timeout')),10000);
            img.onload=()=>{clearTimeout(timer);resolve();};
            img.onerror=()=>{clearTimeout(timer);reject(new Error('Map tile unavailable'));};
          }));
          layer.append(img);
          img.src='https://tile.openstreetmap.org/'+z+'/'+x+'/'+y+'.png';
        }
        await Promise.all(images);
        pins.forEach(pin=>{
          const [x,y]=project(Number(pin.dataset.lat),Number(pin.dataset.lon),z);
          pin.dataset.streetX=((x-left)/w*100)+'%';pin.dataset.streetY=((y-top)/h*100)+'%';
        });
        loaded=true;showStreet(true);
      }catch(_){layer.replaceChildren();providerStatus.textContent='Street tiles unavailable. The schematic and news directory still work.';}
      finally{toggle.disabled=false;}
    });
    const selectArea=(slug)=>{
      $$('[data-area-map] [data-map-area]').forEach(pin=>{
        pin.setAttribute('aria-pressed',String(pin.dataset.mapArea===slug));
      });
      $$('[data-area-row]').forEach(row=>{
        row.classList.toggle('is-selected',row.dataset.areaRow===slug);
      });
      const row=$$('[data-area-row]').find(x=>x.dataset.areaRow===slug);
      const status=$('[data-area-map-selection]');
      const name=row?.querySelector('h3')?.textContent||slug;
      if(status) status.textContent=name+' highlighted. Open the area to read matching stories.';
      row?.scrollIntoView({behavior:scrollBehavior,block:'nearest'});
    };
    $$('[data-map-area]').forEach(button=>{
      button.addEventListener('click',()=>selectArea(button.dataset.mapArea));
    });
  }

  // Optional consent-based nearest-neighbourhood suggestion. Coordinates
  // remain in the browser; neither coordinates nor accuracy are transmitted.
  const findArea=$('[data-find-area]');
  if(findArea){
    const geoStatus=$('[data-geo-status]');
    findArea.addEventListener('click',()=>{
      if(!navigator.geolocation){
        if(geoStatus)geoStatus.textContent='Location is unavailable. Choose neighbourhoods manually.';
        return;
      }
      findArea.disabled=true;
      if(geoStatus)geoStatus.textContent='Checking approximate location…';
      navigator.geolocation.getCurrentPosition(position=>{
        findArea.disabled=false;
        const {latitude,longitude,accuracy}=position.coords;
        if(!Number.isFinite(latitude)||!Number.isFinite(longitude)||!Number.isFinite(accuracy)||accuracy>3000){
          if(geoStatus)geoStatus.textContent='Location is not precise enough. Select your area manually.';
          return;
        }
        const rad=x=>x*Math.PI/180;
        const distance=(lat,lon)=>{
          const a=Math.sin(rad(lat-latitude)/2)**2
            +Math.cos(rad(latitude))*Math.cos(rad(lat))*Math.sin(rad(lon-longitude)/2)**2;
          return 6371*2*Math.atan2(Math.sqrt(a),Math.sqrt(Math.max(0,1-a)));
        };
        const candidates=$$('[data-geo-area]').map(el=>({
          name:el.dataset.geoArea,
          km:distance(Number(el.dataset.geoLat),Number(el.dataset.geoLon))
        })).filter(x=>Number.isFinite(x.km)&&x.name);
        candidates.sort((a,b)=>a.km-b.km);
        const specific=candidates.find(x=>x.name!=='Pune'&&x.km<=4.5);
        const nearest=specific||candidates.find(x=>x.km<=4.5);
        if(!nearest){
          if(geoStatus)geoStatus.textContent='No nearby mapped area identified. Choose an area manually.';
          return;
        }
        const input=$$('input[name="areas"]',prefForm).find(el=>el.value===nearest.name);
        if(!input){
          if(geoStatus)geoStatus.textContent='Select a neighbourhood manually.';
          return;
        }
        input.checked=true;
        if(geoStatus)geoStatus.textContent='Suggested '+nearest.name+'. Review the selection, then select Save My Pune.';
        input.closest('label')?.scrollIntoView({behavior:scrollBehavior,block:'nearest'});
      },()=>{
        findArea.disabled=false;
        if(geoStatus)geoStatus.textContent='Location permission was unavailable. Select areas manually.';
      },{enableHighAccuracy:false,timeout:12000,maximumAge:0});
    });
  }

  const notifyForm=$('[data-notification-preferences]');
  if(notifyForm){
    notifyForm.addEventListener('submit',async(e)=>{
      e.preventDefault();
      const status=$('[data-notification-status]',notifyForm);
      const payload={timezone:$('[name="timezone"]',notifyForm)?.value||'Asia/Kolkata'};
      for(const name of ['enabled','breaking','area_alerts','topic_alerts','morning_digest','evening_digest','weekend_digest']){
        payload[name]=!!$('[name="'+name+'"]',notifyForm)?.checked;
      }
      if(status)status.textContent='Saving…';
      try{
        await api('/api/v1/me/notification-preferences',{method:'PATCH',body:JSON.stringify(payload)});
        if(status)status.textContent='Saved';
        toast('Alert preferences updated');
      }catch(err){if(status)status.textContent='Could not save';toast(err.message);}
    });
  }

  const b64ToUint8=(value='')=>{
    const padding='='.repeat((4-value.length%4)%4);
    const raw=atob((value+padding).replace(/-/g,'+').replace(/_/g,'/'));
    return Uint8Array.from([...raw].map(c=>c.charCodeAt(0)));
  };
  $('[data-enable-push]')?.addEventListener('click',async(e)=>{
    const button=e.currentTarget;
    const status=$('[data-notification-status]');
    const vapid=$('meta[name="push-vapid-key"]')?.content||'';
    if(!('serviceWorker'in navigator)||!('PushManager'in window)){if(status)status.textContent='Push is not supported in this browser';return;}
    if(!vapid){if(status)status.textContent='Browser push transport is not configured yet';return;}
    button.disabled=true;
    try{
      const permission=await Notification.requestPermission();
      if(permission!=='granted')throw new Error('Notification permission was not granted');
      const registration=await navigator.serviceWorker.register(urlFor('/sw.js'),{scope:urlFor('/')});
      const subscription=await registration.pushManager.subscribe({userVisibleOnly:true,applicationServerKey:b64ToUint8(vapid)});
      await api('/api/v1/me/push-subscriptions',{method:'POST',body:JSON.stringify({subscription:subscription.toJSON()})});
      if(status)status.textContent='Browser push registered';
      toast('Browser push registered');
    }catch(err){if(status)status.textContent=err.message;toast(err.message);}finally{button.disabled=false;}
  });

  const storyId=$('meta[name="pm-story-id"]')?.content||'';
  if(storyId){
    analyticsTrack('story_open',{story_id:storyId,path:location.pathname});
    const sent=new Set();
    const onRead=()=>{
      const doc=document.documentElement;
      const max=Math.max(1,doc.scrollHeight-window.innerHeight);
      const pct=Math.min(100,Math.round((window.scrollY/max)*100));
      for(const threshold of [25,50,90]){
        if(pct>=threshold&&!sent.has(threshold)){
          sent.add(threshold);
          analyticsTrack(`story_read_${threshold}`,{story_id:storyId,path:location.pathname});
        }
      }
    };
    addEventListener('scroll',onRead,{passive:true});
    onRead();
  }

  // Gallery horizontal swipe / drag.
  const gallery = $('[data-gallery]');
  if (gallery) {
    const track = $('.gallerytrack', gallery); const slides = $$('.gslide', gallery); const dots = $$('.gdot', gallery); const counter=$('[data-gallery-index]',gallery);
    let index=0, startX=0, delta=0, dragging=false;
    const set = (n, animate=true) => {
      index=Math.max(0,Math.min(slides.length-1,n));
      track.style.transition=animate?'transform .34s cubic-bezier(.2,.8,.2,1)':'none';
      track.style.transform=`translateX(${-index*100}%)`;
      dots.forEach((d,i)=>d.classList.toggle('active',i===index)); if(counter) counter.textContent=index+1;
      if(slides.length>1&&index===slides.length-1)analyticsTrack('gallery_complete',{slides:slides.length,path:location.pathname});
    };
    gallery.addEventListener('pointerdown',e=>{dragging=true;startX=e.clientX;delta=0;gallery.setPointerCapture?.(e.pointerId);track.style.transition='none';});
    gallery.addEventListener('pointermove',e=>{if(!dragging)return;delta=e.clientX-startX;track.style.transform=`translateX(calc(${-index*100}% + ${delta}px))`;});
    const end=()=>{if(!dragging)return;dragging=false;if(Math.abs(delta)>45)set(index+(delta<0?1:-1));else set(index);};
    gallery.addEventListener('pointerup',end); gallery.addEventListener('pointercancel',end);
  }

  // Live updates: incremental polling fallback; SSE can be enabled server-side later.
  const live = $('#liveTimeline');
  function insertLive(row, announce=false) {
    if (!live || !row) return;
    if (live.querySelector(`[data-update-id="${row.id}"]`)) return;
    const article=document.createElement('article'); article.className='live-card'; article.dataset.updateId=row.id;
    const d=new Date(row.published_at); const time=Number.isNaN(d.getTime())?'NOW':d.toLocaleTimeString([], {hour:'2-digit',minute:'2-digit'});
    article.innerHTML=`<div class="live-time">${esc(time)} · ${esc(row.type||'Update')}</div><h3>${esc(row.headline||'Update')}</h3><p>${esc(row.body||'')}</p>`;
    live.prepend(article); live.dataset.last=row.published_at || live.dataset.last;
    if (window.gsap && !reducedMotion) window.gsap.from(article,{y:-16,opacity:0,duration:.35});
    if(announce) toast('New live update inserted');
  }
  if (live) {
    const liveId=live.dataset.liveId;
    setInterval(async()=>{
      if (document.hidden) return;
      try {
        const after=live.dataset.last||''; const rows=await api(`/api/v1/live/${liveId}/updates?after=${encodeURIComponent(after)}`);
        [...rows].reverse().forEach(r=>insertLive(r, true));
      } catch(_) {}
    },12000);
  }

  // Watch entries are image-led story cards, not playable video. Track visibility
  // without exposing a fake pause/play interaction on static editorial imagery.
  $$('.reel').forEach((reel,i)=>{
    if('IntersectionObserver' in window){
      const io=new IntersectionObserver(entries=>entries.forEach(entry=>{if(entry.isIntersecting&&entry.intersectionRatio>.7){analyticsTrack('reel_view',{index:i,path:location.pathname});io.disconnect();}}),{threshold:[.7]});
      io.observe(reel);
    }
  });
})();

// M6 notification read interaction
(()=>{document.querySelectorAll('[data-notification-id]').forEach(row=>row.addEventListener('click',async()=>{if(!row.classList.contains('unread'))return;try{await fetch(`${document.querySelector('meta[name="app-base-path"]')?.content||''}/api/v1/notifications/${row.dataset.notificationId}/read`,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':document.querySelector('meta[name="csrf-token"]')?.content||''},body:'{}'});row.classList.remove('unread');}catch(_){}}));})();
