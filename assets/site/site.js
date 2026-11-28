(()=>{
  const btn=document.querySelector('[data-site-menu]'),nav=document.querySelector('[data-site-mobile-nav]');
  btn?.addEventListener('click',()=>nav?.classList.toggle('open'));
  document.querySelectorAll('[data-site-lang]').forEach(b=>b.addEventListener('click',()=>{const f=document.createElement('form');f.method='post';f.action=b.dataset.url;f.innerHTML=`<input type="hidden" name="_token" value="${b.dataset.csrf}"><input type="hidden" name="language" value="${b.dataset.siteLang}">`;document.body.appendChild(f);f.submit()}));

  document.querySelectorAll('.home-background-video').forEach(v=>{
    const speed=parseFloat(v.dataset.speed||'1');if(Number.isFinite(speed))v.playbackRate=speed;if(v.autoplay)v.muted=true;
    const mark=()=>v.closest('.site-video-backdrop')?.classList.add('video-ready');v.addEventListener('loadeddata',mark,{once:true});v.addEventListener('canplay',mark,{once:true});
    const attempt=()=>{const p=v.play?.();if(p&&typeof p.catch==='function')p.catch(()=>{});};if(v.autoplay)attempt();const retry=()=>{if(v.autoplay&&v.paused)attempt();};window.addEventListener('pointerdown',retry,{once:true,passive:true});window.addEventListener('keydown',retry,{once:true});
  });

  document.querySelectorAll('[data-hero-rotator]').forEach(el=>{
    let items=[];try{items=JSON.parse(el.dataset.items||'[]')}catch(e){};items=items.filter(Boolean);if(items.length<2)return;let i=0;const text=el.querySelector('span');setInterval(()=>{el.classList.add('changing');setTimeout(()=>{i=(i+1)%items.length;text.textContent=items[i];el.classList.remove('changing')},310)},4300);
  });

  // Product-card auto sliders: ported from the supplied Ritzy Hair sample.
  // Every product owns its own track, index and timer, so gallery shots never
  // spill into the next product card and the cards do not all change at once.
  function initCardSliders(root=document){
    root.querySelectorAll('[data-product-slider]').forEach(media=>{
      if(media.dataset.sliderReady==='1')return;media.dataset.sliderReady='1';
      const track=media.querySelector('.slide-track');
      const slides=[...media.querySelectorAll('.slide-track .store-product-slide')];
      const dots=[...media.querySelectorAll('.slider-dots [data-product-dot]')];
      if(!track||slides.length<2)return;
      let idx=0,timer=null,visible=true,hovered=false;
      const base=Math.max(1500,parseInt(media.dataset.intervalBase||'2400',10)||2400);
      const jitter=Math.max(0,parseInt(media.dataset.intervalJitter||'800',10)||0);
      const interval=base+(jitter?Math.round(Math.random()*jitter):0);
      const setSlide=n=>{
        idx=(n+slides.length)%slides.length;
        track.style.transform=`translate3d(-${idx*100}%,0,0)`;
        dots.forEach((d,i)=>d.classList.toggle('active',i===idx));
      };
      const stop=()=>{if(timer){clearInterval(timer);timer=null;}};
      const start=()=>{stop();if(!visible||hovered)return;timer=setInterval(()=>setSlide(idx+1),interval);};
      dots.forEach((d,i)=>d.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();setSlide(i);start();}));
      media.addEventListener('mouseenter',()=>{hovered=true;stop()});
      media.addEventListener('mouseleave',()=>{hovered=false;start()});
      media._setSliderVisible=v=>{visible=v;v?start():stop()};
      setSlide(0);start();
    });
  }
  initCardSliders(document);
  const sliderEls=[...document.querySelectorAll('[data-product-slider]')];
  if('IntersectionObserver' in window){
    const observer=new IntersectionObserver(entries=>entries.forEach(entry=>entry.target._setSliderVisible?.(entry.isIntersecting)),{rootMargin:'150px'});
    sliderEls.forEach(el=>observer.observe(el));
  }


  document.querySelectorAll('[data-detail-gallery]').forEach(g=>{
    const track=g.querySelector('.v180-product-track'),imgs=[...g.querySelectorAll('.v180-product-track img')],thumbs=[...g.querySelectorAll('[data-detail-thumb]')];if(!track||imgs.length<2)return;let i=0,timer;const show=n=>{i=(n+imgs.length)%imgs.length;track.style.transform=`translateX(-${i*100}%)`;thumbs.forEach((b,k)=>b.classList.toggle('active',k===i))};g.querySelector('[data-detail-prev]')?.addEventListener('click',()=>show(i-1));g.querySelector('[data-detail-next]')?.addEventListener('click',()=>show(i+1));thumbs.forEach((b,k)=>b.addEventListener('click',()=>show(k)));const start=()=>{clearInterval(timer);timer=setInterval(()=>show(i+1),2600)};g.addEventListener('mouseenter',()=>clearInterval(timer));g.addEventListener('mouseleave',start);start();
  });

  document.querySelectorAll('[data-story-carousel]').forEach(c=>{
    const slides=[...c.querySelectorAll('[data-story-slide]')],dots=[...c.querySelectorAll('[data-story-dot]')];if(!slides.length)return;let i=0,timer=null;
    const stopVideos=()=>slides.forEach(s=>{const v=s.querySelector('video');if(v){v.pause();try{v.currentTime=0}catch(e){}}});
    const schedule=()=>{clearTimeout(timer);timer=setTimeout(()=>show(i+1),14000)};
    const show=n=>{i=(n+slides.length)%slides.length;stopVideos();slides.forEach((s,k)=>s.classList.toggle('active',k===i));dots.forEach((d,k)=>d.classList.toggle('active',k===i));const v=slides[i].querySelector('video');if(v){v.muted=true;const p=v.play();if(p&&p.catch)p.catch(()=>{});}schedule()};
    slides.forEach((s,k)=>{const v=s.querySelector('video');v?.addEventListener('ended',()=>{if(k===i)show(i+1)});s.querySelector('[data-story-sound]')?.addEventListener('click',e=>{e.preventDefault();if(!v)return;v.muted=!v.muted;e.currentTarget.textContent=v.muted?'♪':'🔊';if(v.paused)v.play().catch(()=>{})})});
    c.querySelector('[data-story-prev]')?.addEventListener('click',()=>show(i-1));c.querySelector('[data-story-next]')?.addEventListener('click',()=>show(i+1));dots.forEach((d,k)=>d.addEventListener('click',()=>show(k)));show(0);
  });

  document.querySelectorAll('[data-menu-minus]').forEach(b=>b.addEventListener('click',()=>{const i=b.parentElement?.querySelector('input');if(i)i.value=Math.max(parseInt(i.min||'1',10),parseInt(i.value||'1',10)-1)}));
  document.querySelectorAll('[data-menu-plus]').forEach(b=>b.addEventListener('click',()=>{const i=b.parentElement?.querySelector('input');if(i)i.value=Math.min(parseInt(i.max||'99',10),parseInt(i.value||'1',10)+1)}));
  const toast=(message)=>{const el=document.querySelector('[data-site-toast]');if(!el)return;el.textContent=message||'';el.classList.add('show');clearTimeout(el._toastTimer);el._toastTimer=setTimeout(()=>el.classList.remove('show'),2600)};
  const updateListCount=count=>document.querySelectorAll('[data-list-count]').forEach(el=>{el.textContent=String(count);el.classList.toggle('has-items',Number(count)>0)});

  // Retail "Shopping List" uses the existing reliable website-cart session internally,
  // but the customer never has to leave the product/shop page just to save an item.
  document.querySelectorAll('form[data-shopping-list-add]').forEach(form=>form.addEventListener('submit',async e=>{
    e.preventDefault();const button=form.querySelector('button[type="submit"]');const original=button?.innerHTML;if(button){button.disabled=true;button.textContent='…'}
    const fd=new FormData(form);fd.set('ajax','1');
    try{const res=await fetch(form.action,{method:'POST',body:fd,headers:{'Accept':'application/json'}});const data=await res.json();if(!res.ok||!data.ok)throw new Error(data.message||'Could not add item');updateListCount(data.count||0);toast(data.message||'Added');if(button){button.classList.add('saved');setTimeout(()=>button.classList.remove('saved'),900)}}catch(err){toast(err?.message||'Could not save item');}
    finally{if(button){button.disabled=false;if(original!==undefined)button.innerHTML=original}}
  }));

  const mainQty=document.querySelector('#productQty');
  const syncMainQty=()=>{if(!mainQty)return;const min=parseInt(mainQty.min||'1',10),max=parseInt(mainQty.max||'99',10);let v=parseInt(mainQty.value||'1',10)||1;v=Math.max(min,Math.min(max,v));mainQty.value=String(v);document.querySelectorAll('[data-sync-qty]').forEach(i=>i.value=String(v));document.querySelectorAll('[data-order-qty],[data-order-qty-input]').forEach(i=>i.value=String(v));};
  document.querySelectorAll('[data-qty-minus]').forEach(b=>b.addEventListener('click',()=>{if(mainQty){mainQty.value=String((parseInt(mainQty.value||'1',10)||1)-1);syncMainQty()}}));
  document.querySelectorAll('[data-qty-plus]').forEach(b=>b.addEventListener('click',()=>{if(mainQty){mainQty.value=String((parseInt(mainQty.value||'1',10)||1)+1);syncMainQty()}}));
  mainQty?.addEventListener('input',syncMainQty);syncMainQty();
  document.querySelector('[data-mobile-list-add]')?.addEventListener('click',()=>document.querySelector('form[data-shopping-list-add]')?.requestSubmit());

  const formatOrderMoney=(amount,currency)=>{const n=Number(amount)||0;if(currency==='XAF')return new Intl.NumberFormat('fr-FR',{maximumFractionDigits:0}).format(n)+' F CFA';if(currency==='EUR')return new Intl.NumberFormat(undefined,{style:'currency',currency:'EUR'}).format(n);if(currency==='USD')return new Intl.NumberFormat(undefined,{style:'currency',currency:'USD'}).format(n);return new Intl.NumberFormat().format(n)+' '+currency;};

  // Single-product three-step quick order.
  const qModal=document.querySelector('[data-quick-order-modal]'),qForm=document.querySelector('[data-quick-order-form]');
  if(qModal&&qForm){
    let step=1;const steps=[...qModal.querySelectorAll('[data-wizard-step]')],dots=[...qModal.querySelectorAll('[data-wizard-dot]')];
    const setStep=n=>{step=Math.max(1,Math.min(3,n));steps.forEach(s=>s.classList.toggle('active',Number(s.dataset.wizardStep)===step));dots.forEach(d=>d.classList.toggle('active',Number(d.dataset.wizardDot)<=step));if(step===3){const qty=parseInt(qForm.querySelector('[data-order-qty]')?.value||'1',10)||1;const name=qForm.querySelector('[name="name"]')?.value.trim()||'';const phone=qForm.querySelector('[name="phone"]')?.value.trim()||'';const fulfillment=qForm.querySelector('[name="fulfillment"]:checked')?.value||'pickup';qForm.querySelector('[data-review-qty]').textContent=String(qty);qForm.querySelector('[data-review-contact]').textContent=[name,phone].filter(Boolean).join(' · ');qForm.querySelector('[data-review-fulfillment]').textContent=fulfillment==='delivery'?'Delivery':'Collect from shop';qForm.querySelector('[data-review-total]').textContent=formatOrderMoney(qty*Number(qForm.dataset.unitPrice||0),qForm.dataset.currency||'XAF');}}
    const open=()=>{syncMainQty();qModal.classList.add('open');qModal.setAttribute('aria-hidden','false');document.body.classList.add('modal-open');setStep(1);setTimeout(()=>qModal.querySelector('input,button')?.focus(),40)};
    const close=()=>{qModal.classList.remove('open');qModal.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open')};
    document.querySelectorAll('[data-quick-order-open]').forEach(b=>b.addEventListener('click',open));qModal.querySelectorAll('[data-modal-close]').forEach(b=>b.addEventListener('click',close));
    const deliveryField=qForm.querySelector('[data-delivery-address]'),deliveryInput=deliveryField?.querySelector('input');
    const syncDelivery=()=>{const delivery=qForm.querySelector('[name="fulfillment"]:checked')?.value==='delivery';deliveryField?.classList.toggle('show',delivery);if(deliveryInput)deliveryInput.required=delivery;qForm.querySelectorAll('.choice-card').forEach(c=>c.classList.toggle('active',c.querySelector('input')?.checked));};qForm.querySelectorAll('[name="fulfillment"]').forEach(r=>r.addEventListener('change',syncDelivery));syncDelivery();
    const orderInput=qForm.querySelector('[data-order-qty-input]'),hiddenQty=qForm.querySelector('[data-order-qty]');const syncOrderQty=()=>{if(!orderInput)return;let v=parseInt(orderInput.value||'1',10)||1;v=Math.max(parseInt(orderInput.min||'1',10),Math.min(parseInt(orderInput.max||'99',10),v));orderInput.value=String(v);if(hiddenQty)hiddenQty.value=String(v);if(mainQty){mainQty.value=String(v);syncMainQty();}};
    qForm.querySelector('[data-order-minus]')?.addEventListener('click',()=>{orderInput.value=String((parseInt(orderInput.value||'1',10)||1)-1);syncOrderQty()});qForm.querySelector('[data-order-plus]')?.addEventListener('click',()=>{orderInput.value=String((parseInt(orderInput.value||'1',10)||1)+1);syncOrderQty()});orderInput?.addEventListener('input',syncOrderQty);
    qModal.querySelectorAll('[data-wizard-next]').forEach(b=>b.addEventListener('click',()=>{if(step===2){const required=[...qForm.querySelectorAll('[data-wizard-step="2"] [required]')];for(const field of required){if(!field.checkValidity()){field.reportValidity();field.focus();return;}}}setStep(step+1)}));qModal.querySelectorAll('[data-wizard-back]').forEach(b=>b.addEventListener('click',()=>setStep(step-1)));
  }

  // Shopping-list checkout wizard: order the saved list without navigating to a long checkout form.
  const lModal=document.querySelector('[data-list-order-modal]'),lForm=document.querySelector('[data-list-order-form]');
  if(lModal&&lForm){let step=1;const steps=[...lModal.querySelectorAll('[data-list-step]')],dots=[...lModal.querySelectorAll('[data-list-dot]')];const setStep=n=>{step=Math.max(1,Math.min(3,n));steps.forEach(s=>s.classList.toggle('active',Number(s.dataset.listStep)===step));dots.forEach(d=>d.classList.toggle('active',Number(d.dataset.listDot)<=step));if(step===3){const name=lForm.querySelector('[name="name"]')?.value.trim()||'',phone=lForm.querySelector('[name="phone"]')?.value.trim()||'',f=lForm.querySelector('[name="fulfillment"]:checked')?.value||'pickup';lForm.querySelector('[data-list-review-contact]').textContent=[name,phone].filter(Boolean).join(' · ');lForm.querySelector('[data-list-review-fulfillment]').textContent=f==='delivery'?'Delivery':'Collect from shop';}};const open=()=>{lModal.classList.add('open');lModal.setAttribute('aria-hidden','false');document.body.classList.add('modal-open');setStep(1)};const close=()=>{lModal.classList.remove('open');lModal.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open')};document.querySelector('[data-list-order-open]')?.addEventListener('click',open);lModal.querySelectorAll('[data-list-order-close]').forEach(x=>x.addEventListener('click',close));const addressWrap=lForm.querySelector('[data-list-delivery-address]'),address=addressWrap?.querySelector('input');const syncDelivery=()=>{const d=lForm.querySelector('[name="fulfillment"]:checked')?.value==='delivery';addressWrap?.classList.toggle('show',d);if(address)address.required=d;lForm.querySelectorAll('.choice-card').forEach(c=>c.classList.toggle('active',c.querySelector('input')?.checked));};lForm.querySelectorAll('[name="fulfillment"]').forEach(r=>r.addEventListener('change',syncDelivery));syncDelivery();lModal.querySelectorAll('[data-list-next]').forEach(b=>b.addEventListener('click',()=>{if(step===2){for(const field of lForm.querySelectorAll('[data-list-step="2"] [required]')){if(!field.checkValidity()){field.reportValidity();field.focus();return;}}}setStep(step+1)}));lModal.querySelectorAll('[data-list-back]').forEach(b=>b.addEventListener('click',()=>setStep(step-1)));}

  // Contact page uses a tiny two-step popup instead of a long first-view form.
  const cModal=document.querySelector('[data-contact-wizard]'),cForm=document.querySelector('[data-contact-form]');
  if(cModal&&cForm){let step=1;const setStep=n=>{step=Math.max(1,Math.min(2,n));cModal.querySelectorAll('[data-contact-step]').forEach(s=>s.classList.toggle('active',Number(s.dataset.contactStep)===step));cModal.querySelectorAll('[data-contact-dot]').forEach(d=>d.classList.toggle('active',Number(d.dataset.contactDot)<=step));};const open=()=>{cModal.classList.add('open');cModal.setAttribute('aria-hidden','false');document.body.classList.add('modal-open');setStep(1)};const close=()=>{cModal.classList.remove('open');cModal.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open')};document.querySelector('[data-contact-wizard-open]')?.addEventListener('click',open);cModal.querySelectorAll('[data-contact-close]').forEach(x=>x.addEventListener('click',close));cModal.querySelector('[data-contact-next]')?.addEventListener('click',()=>{const name=cForm.querySelector('[name="name"]');if(name&&!name.checkValidity()){name.reportValidity();return;}setStep(2)});cModal.querySelector('[data-contact-back]')?.addEventListener('click',()=>setStep(1));}

  document.addEventListener('keydown',e=>{if(e.key==='Escape')document.querySelectorAll('.smart-modal.open').forEach(m=>{m.classList.remove('open');m.setAttribute('aria-hidden','true');document.body.classList.remove('modal-open')})});
  setTimeout(()=>document.querySelectorAll('.site-alert').forEach(x=>x.classList.add('fade')),6000);
})();
