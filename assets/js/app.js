(function(){
  const body=document.body;
  const $=(sel,ctx=document)=>ctx.querySelector(sel);
  const $$=(sel,ctx=document)=>Array.from(ctx.querySelectorAll(sel));
  const spLang=String(window.SMARTPOS_LANG||document.documentElement.lang||'en').toLowerCase();
  const spMap=window.SMARTPOS_I18N||{};
  const spLower={}; Object.keys(spMap).forEach(k=>{spLower[String(k).trim().toLowerCase()]=spMap[k];});
  function spT(value){
    if(spLang!=='fr'||value===null||value===undefined)return String(value??'');
    const raw=String(value), lead=(raw.match(/^\s*/)||[''])[0], trail=(raw.match(/\s*$/)||[''])[0], core=raw.trim().replace(/\s+/g,' ');
    if(!core)return raw;
    if(Object.prototype.hasOwnProperty.call(spMap,core))return lead+spMap[core]+trail;
    const low=core.toLowerCase(); if(Object.prototype.hasOwnProperty.call(spLower,low))return lead+spLower[low]+trail;
    let m;
    if((m=core.match(/^(\d+) customer birthday reminder(s?)\.$/i)))return lead+m[1]+' rappel'+(Number(m[1])===1?'':'s')+' d’anniversaire client.'+trail;
    if((m=core.match(/^In (\d+) day(s?)$/i)))return lead+'Dans '+m[1]+' jour'+(Number(m[1])===1?'':'s')+trail;
    if((m=core.match(/^Customer selected:\s*(.+)$/i)))return lead+'Client sélectionné : '+m[1]+trail;
    if((m=core.match(/^Low stock\. Only ([\d., ]+) (.+) available\.?$/i)))return lead+'Stock faible. Seulement '+m[1]+' '+m[2]+' disponible(s).'+trail;
    if((m=core.match(/^OUT OF STOCK\. (.+) cannot be sold until stock is received\.$/i)))return lead+'RUPTURE DE STOCK. '+m[1]+' ne peut pas être vendu avant réception de nouveau stock.'+trail;
    return raw;
  }
  function translateDynamic(root){
    if(spLang!=='fr'||!root)return;
    const walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT); const nodes=[]; while(walker.nextNode())nodes.push(walker.currentNode);
    nodes.forEach(n=>{if(n.parentElement&&/^(SCRIPT|STYLE|TEXTAREA)$/i.test(n.parentElement.tagName))return; const v=spT(n.nodeValue); if(v!==n.nodeValue)n.nodeValue=v;});
    if(root.nodeType===1){[root,...root.querySelectorAll('*')].forEach(el=>['placeholder','title','aria-label','data-confirm'].forEach(a=>{if(el.hasAttribute&&el.hasAttribute(a)){const old=el.getAttribute(a);const nv=spT(old);if(nv!==old)el.setAttribute(a,nv);}}));}
  }
  const soundsEnabled=()=>String(body?.dataset?.posSounds||'1')!=='0';
  const beepUrl=()=>document.querySelector('meta[name="smartpos-beep"]')?.content||'';
  let audioCtx=null;

  function playProductSound(){
    if(!soundsEnabled())return;
    const src=beepUrl(); if(!src)return;
    try{const a=new Audio(src);a.volume=.75;const p=a.play();if(p&&p.catch)p.catch(()=>{});}catch(e){}
  }
  function playTone(type='success'){
    if(!soundsEnabled())return;
    try{
      audioCtx=audioCtx||new (window.AudioContext||window.webkitAudioContext)();
      const now=audioCtx.currentTime; const osc=audioCtx.createOscillator(); const gain=audioCtx.createGain();
      osc.type=type==='error'?'square':'sine'; osc.frequency.setValueAtTime(type==='error'?190:(type==='warning'?430:720),now);
      if(type==='success')osc.frequency.exponentialRampToValueAtTime(980,now+.12);
      gain.gain.setValueAtTime(.0001,now);gain.gain.exponentialRampToValueAtTime(.12,now+.015);gain.gain.exponentialRampToValueAtTime(.0001,now+.18);
      osc.connect(gain);gain.connect(audioCtx.destination);osc.start(now);osc.stop(now+.2);
    }catch(e){}
  }
  function feedback(message,type='success',product=false){
    message=spT(message);
    const el=$('#smartposFeedback');
    if(el){el.textContent=message;el.className='feedback-toast show '+type;clearTimeout(el._timer);el._timer=setTimeout(()=>{el.className='feedback-toast';},2800);}
    if(product)playProductSound(); else playTone(type);
  }
  window.smartPOSFeedback=feedback;

  function net(){body.classList.toggle('offline',!navigator.onLine);const el=document.querySelector('[data-connection]');if(el)el.textContent=spT(navigator.onLine?'Connected':'Working Offline');}
  addEventListener('online',()=>{net();feedback('Connection restored. Smart POS is online.','success');});
  addEventListener('offline',()=>{net();feedback('Working offline. New work will wait for the local server.','warning');});net();

  $$('[data-feedback-type]').forEach(el=>{const type=el.dataset.feedbackType||'success';setTimeout(()=>playTone(type),80);});

  // Lightweight live operational refresh for online-menu queues. Avoid reloading while a user is typing.
  const autoRefresh=$('[data-auto-refresh]');
  if(autoRefresh){
    const seconds=Math.max(8,parseInt(autoRefresh.dataset.autoRefresh||'12',10)||12);
    const liveKey=autoRefresh.dataset.liveOrderKey||'';
    const liveCount=parseInt(autoRefresh.dataset.liveOrderCount||'0',10)||0;
    if(liveKey){
      try{const key='smartpos_live_count_'+liveKey;const prev=parseInt(sessionStorage.getItem(key)||String(liveCount),10)||0;sessionStorage.setItem(key,String(liveCount));if(liveCount>prev)setTimeout(()=>feedback('New online menu order received.','success'),450);}catch(e){}
    }
    setInterval(()=>{
      if(document.hidden)return;
      const a=document.activeElement;
      if(a&&/^(INPUT|SELECT|TEXTAREA)$/i.test(a.tagName))return;
      if(document.querySelector('.scanner-modal:not(.hide),dialog[open],.modal.show'))return;
      location.reload();
    },seconds*1000);
  }
  const birthdayReminder=$('[data-birthday-reminder]');
  if(birthdayReminder){
    const count=parseInt(birthdayReminder.dataset.birthdayCount||'0',10)||0;
    const today=new Date().toISOString().slice(0,10); const key='smartpos_birthday_notice_'+today;
    try{if(count>0&&!sessionStorage.getItem(key)){sessionStorage.setItem(key,'1');setTimeout(()=>feedback(count+' customer birthday reminder'+(count===1?'':'s')+'.','success'),550);}}catch(e){}
  }
  $$('[data-confirm]').forEach(el=>el.addEventListener('click',e=>{if(!confirm(el.dataset.confirm||'Are you sure?')){e.preventDefault();return;}playTone('warning');}));
  $$('[data-auto-submit]').forEach(el=>el.addEventListener('change',()=>el.form&&el.form.submit()));
  const tip=$('[data-first-tip]'); if(tip){const key='smartpos_tip_'+tip.dataset.firstTip;if(localStorage.getItem(key))tip.remove();else tip.querySelector('[data-tip-close]')?.addEventListener('click',()=>{localStorage.setItem(key,'1');tip.remove()});}

  // Sell/POS focus mode: hide all application chrome and optionally use the browser Fullscreen API.
  const posFullscreenButton=$('[data-pos-fullscreen]');
  const posFocusKey='smartpos_pos_focus';
  function syncPosFocusButton(){
    if(!posFullscreenButton)return;
    const on=body.classList.contains('pos-focus-mode');
    posFullscreenButton.setAttribute('aria-pressed',on?'true':'false');
    const label=posFullscreenButton.querySelector('[data-pos-fullscreen-label]');
    if(label)label.textContent=spT(on?'EXIT FULL SCREEN':'FULL SCREEN');
    posFullscreenButton.title=spT(on?'Exit POS full screen':'Show only the POS workspace');
  }
  async function enterPosFocus(){
    body.classList.add('pos-focus-mode');
    try{sessionStorage.setItem(posFocusKey,'1');}catch(e){}
    syncPosFocusButton();
    try{if(!document.fullscreenElement&&document.documentElement.requestFullscreen)await document.documentElement.requestFullscreen();}catch(e){}
    feedback('POS full screen enabled.','success');
  }
  async function exitPosFocus(){
    body.classList.remove('pos-focus-mode');
    try{sessionStorage.removeItem(posFocusKey);}catch(e){}
    syncPosFocusButton();
    try{if(document.fullscreenElement&&document.exitFullscreen)await document.exitFullscreen();}catch(e){}
    feedback('POS full screen closed.','success');
  }
  if(posFullscreenButton){
    try{if(sessionStorage.getItem(posFocusKey)==='1')body.classList.add('pos-focus-mode');}catch(e){}
    syncPosFocusButton();
    posFullscreenButton.addEventListener('click',()=>body.classList.contains('pos-focus-mode')?exitPosFocus():enterPosFocus());
    document.addEventListener('fullscreenchange',()=>{
      if(!document.fullscreenElement&&body.classList.contains('pos-focus-mode')){
        body.classList.remove('pos-focus-mode');
        try{sessionStorage.removeItem(posFocusKey);}catch(e){}
        syncPosFocusButton();
      }
    });
    addEventListener('keydown',e=>{if(e.key==='Escape'&&body.classList.contains('pos-focus-mode')&&!document.fullscreenElement){exitPosFocus();}});
  }

  // More behaves like a compact application drop-down list: tap/click, choose one item, menu closes.
  const moreMenu=$('#smartposMoreMenu');
  const moreToggles=$$('[data-more-toggle]');
  let moreTrigger=null;
  function positionMore(trigger){
    if(!moreMenu||!trigger)return;
    moreMenu.style.left='';moreMenu.style.right='';moreMenu.style.top='';moreMenu.style.bottom='';
    const r=trigger.getBoundingClientRect();
    if(innerWidth<=900){
      const width=Math.min(320,innerWidth-16);
      moreMenu.style.width=width+'px';
      moreMenu.style.left=Math.max(8,Math.min(innerWidth-width-8,r.right-width))+'px';
      moreMenu.style.bottom=Math.max(76,innerHeight-r.top+6)+'px';
    }else{
      const width=330;
      moreMenu.style.width=width+'px';
      moreMenu.style.left=Math.max(8,Math.min(innerWidth-width-8,r.right-width))+'px';
      moreMenu.style.top=(r.bottom+6)+'px';
    }
  }
  function openMore(trigger){
    if(!moreMenu)return;moreTrigger=trigger||moreTrigger;positionMore(moreTrigger);moreMenu.classList.add('show');moreMenu.setAttribute('aria-hidden','false');moreToggles.forEach(b=>b.setAttribute('aria-expanded',b===moreTrigger?'true':'false'));
  }
  function closeMore(returnFocus=false){
    if(!moreMenu)return;moreMenu.classList.remove('show');moreMenu.setAttribute('aria-hidden','true');moreToggles.forEach(b=>b.setAttribute('aria-expanded','false'));if(returnFocus&&moreTrigger)moreTrigger.focus();
  }
  moreToggles.forEach(b=>b.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();if(moreMenu?.classList.contains('show')&&moreTrigger===b){closeMore();return;}openMore(b);}));
  moreMenu?.addEventListener('click',e=>{if(e.target.closest('a[role="menuitem"]'))closeMore();});
  document.addEventListener('click',e=>{if(moreMenu?.classList.contains('show')&&!moreMenu.contains(e.target)&&!e.target.closest('[data-more-toggle]'))closeMore();});
  addEventListener('resize',()=>{if(moreMenu?.classList.contains('show'))positionMore(moreTrigger);});
  addEventListener('scroll',()=>{if(moreMenu?.classList.contains('show'))positionMore(moreTrigger);},true);
  addEventListener('keydown',e=>{
    if(!moreMenu?.classList.contains('show'))return;
    const items=$$('a[role="menuitem"]',moreMenu);const active=document.activeElement;let i=items.indexOf(active);
    if(e.key==='Escape'){e.preventDefault();closeMore(true);}
    else if(e.key==='ArrowDown'){e.preventDefault();i=i<0?0:(i+1)%items.length;items[i]?.focus();}
    else if(e.key==='ArrowUp'){e.preventDefault();i=i<0?items.length-1:(i-1+items.length)%items.length;items[i]?.focus();}
    else if(e.key==='Home'){e.preventDefault();items[0]?.focus();}
    else if(e.key==='End'){e.preventDefault();items[items.length-1]?.focus();}
  });

  const csrf=()=>document.querySelector('meta[name="csrf-token"]')?.content||'';
  const base=()=>document.querySelector('meta[name="smartpos-base"]')?.content||'';
  const routeUrl=(route)=>base()+'/index.php?route='+encodeURIComponent(route);
  let scanner=null, scanLocked=false;

  async function ajaxPost(url,formData){
    const res=await fetch(url,{method:'POST',body:formData,headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
    let data={}; try{data=await res.json();}catch(e){data={ok:false,message:'Smart POS could not read the server response.'};}
    if(!res.ok||!data.ok)throw new Error(data.message||'The action could not be completed.');
    return data;
  }

  // POS customer selection is saved immediately so scans, category changes, held sales and payment keep the same customer.
  const posCustomerForm=$('[data-pos-customer-form]');
  const posCustomerSelect=$('[data-pos-customer-select]');
  if(posCustomerForm&&posCustomerSelect){
    posCustomerSelect.addEventListener('change',async()=>{
      const selectedText=posCustomerSelect.options[posCustomerSelect.selectedIndex]?.text||'Customer';
      const formData=new FormData(posCustomerForm); posCustomerSelect.disabled=true;
      try{
        const data=await ajaxPost(posCustomerForm.action,formData);
        $$('[data-pos-current-customer]').forEach(el=>el.textContent=data.customer?.name||selectedText.split(' · ')[0]);
        feedback(data.message||('Customer selected: '+selectedText),'success');
        $('#retailBarcodeSearch')?.focus();
      }catch(err){feedback(err.message||'Customer could not be selected.','error');}
      finally{posCustomerSelect.disabled=false;}
    });
  }

  // Mobile POS basket stays on screen while products are selected. The drawer is optional;
  // the dock always shows item count + total so staff never have to scroll to confirm an add.
  const posCartPanel=$('[data-pos-cart-panel]');
  const posCartBackdrop=$('[data-pos-cart-backdrop]');
  const posBasketToggle=$('[data-pos-basket-toggle]');
  const posBasketClose=$('[data-pos-basket-close]');
  const posDockPay=$('[data-pos-dock-pay]');
  function openPosBasket(){
    if(!posCartPanel)return;
    posCartPanel.classList.add('mobile-open'); posCartBackdrop?.classList.add('show');
    posBasketToggle?.setAttribute('aria-expanded','true'); body.classList.add('pos-basket-open');
  }
  function closePosBasket(){
    posCartPanel?.classList.remove('mobile-open'); posCartBackdrop?.classList.remove('show');
    posBasketToggle?.setAttribute('aria-expanded','false'); body.classList.remove('pos-basket-open');
  }
  posBasketToggle?.addEventListener('click',()=>posCartPanel?.classList.contains('mobile-open')?closePosBasket():openPosBasket());
  posBasketClose?.addEventListener('click',closePosBasket); posCartBackdrop?.addEventListener('click',closePosBasket);
  posDockPay?.addEventListener('click',e=>{if(posDockPay.classList.contains('disabled')){e.preventDefault();feedback('Add a product before payment.','warning');}});

  function cartUpdateForm(item){
    const form=document.createElement('form'); form.method='post'; form.action=routeUrl('/sell/update'); form.dataset.ajaxCartUpdate='';
    const token=document.createElement('input');token.type='hidden';token.name='_token';token.value=csrf();form.appendChild(token);
    const id=document.createElement('input');id.type='hidden';id.name='product_id';id.value=String(item.id);form.appendChild(id);
    const qty=document.createElement('div');qty.className='qty';
    const input=document.createElement('input');input.name='qty';input.type='number';input.min='0';input.step='1';input.value=String(item.qty);input.setAttribute('aria-label',spT('Quantity'));qty.appendChild(input);
    const btn=document.createElement('button');btn.className='btn btn-sm btn-secondary';btn.type='submit';btn.textContent=spT('Update');qty.appendChild(btn);form.appendChild(qty);return form;
  }
  function renderPosCart(data){
    if(!data||!Array.isArray(data.items))return;
    const list=$('[data-pos-cart-list]'), empty=$('[data-pos-cart-empty]'), actions=$('[data-pos-cart-actions]');
    if(list){
      list.innerHTML='';
      data.items.forEach(item=>{
        const row=document.createElement('div');row.className='cart-row';row.dataset.cartProduct=String(item.id);
        const info=document.createElement('div');const strong=document.createElement('strong');strong.textContent=item.name;const meta=document.createElement('div');meta.className='muted';meta.textContent=(item.price_text||item.price)+' × '+(item.qty_text||item.qty);info.append(strong,meta);
        row.append(info,cartUpdateForm(item));list.appendChild(row);
      });
    }
    const hasItems=Number(data.count||0)>0;
    empty?.classList.toggle('hide',hasItems); actions?.classList.toggle('hide',!hasItems);
    $$('[data-pos-cart-count]').forEach(el=>el.textContent=data.count_text??String(data.count||0));
    $$('[data-pos-cart-total]').forEach(el=>el.textContent=data.total_text||'');
    $$('[data-pos-pay-total]').forEach(el=>el.textContent=data.total_text||'');
    $$('[data-pos-dock-count]').forEach(el=>el.textContent=data.count_text??String(data.count||0));
    $$('[data-pos-dock-total]').forEach(el=>el.textContent=data.total_text||'');
    const lastItem=data.items.length?data.items[data.items.length-1]:null; $$('[data-pos-dock-last]').forEach(el=>el.textContent=lastItem?'· '+lastItem.name:'');
    if(posDockPay){posDockPay.classList.toggle('disabled',!hasItems);posDockPay.setAttribute('aria-disabled',hasItems?'false':'true');}
    const dock=$('[data-pos-mobile-dock]'); if(dock){dock.classList.remove('basket-pulse');void dock.offsetWidth;dock.classList.add('basket-pulse');setTimeout(()=>dock.classList.remove('basket-pulse'),420);}
  }

  // POS display options are per device. Mobile starts compact, but users can show/hide pictures,
  // stock quantity and categories without changing company-wide settings.
  const posWorkspace=$('[data-pos-workspace]'); const posViewToggle=$('[data-pos-view-toggle]'); const posViewMenu=$('[data-pos-view-menu]');
  const posPrefKey='smartpos_pos_view_v157';
  function readPosPrefs(){
    const defaults={compact:innerWidth<=900,images:true,stock:true,categories:true};
    try{return Object.assign(defaults,JSON.parse(localStorage.getItem(posPrefKey)||'{}'));}catch(e){return defaults;}
  }
  let posPrefs=readPosPrefs();
  function applyPosPrefs(){
    if(!posWorkspace)return;
    posWorkspace.classList.toggle('pos-compact-cards',!!posPrefs.compact);
    posWorkspace.classList.toggle('pos-hide-images',!posPrefs.images);
    posWorkspace.classList.toggle('pos-hide-stock',!posPrefs.stock);
    posWorkspace.classList.toggle('pos-hide-categories',!posPrefs.categories);
    $$('[data-pos-option]',posViewMenu||document).forEach(input=>{const k=input.dataset.posOption;if(k in posPrefs)input.checked=!!posPrefs[k];});
    try{localStorage.setItem(posPrefKey,JSON.stringify(posPrefs));}catch(e){}
  }
  if(posWorkspace){applyPosPrefs();}
  posViewToggle?.addEventListener('click',e=>{e.stopPropagation();const open=!posViewMenu?.hasAttribute('hidden');if(open){posViewMenu.setAttribute('hidden','');posViewToggle.setAttribute('aria-expanded','false');}else{posViewMenu?.removeAttribute('hidden');posViewToggle.setAttribute('aria-expanded','true');}});
  posViewMenu?.addEventListener('change',e=>{const input=e.target.closest('[data-pos-option]');if(!input)return;posPrefs[input.dataset.posOption]=input.checked;applyPosPrefs();});
  document.addEventListener('click',e=>{if(posViewMenu&&!posViewMenu.hasAttribute('hidden')&&!posViewMenu.contains(e.target)&&!e.target.closest('[data-pos-view-toggle]')){posViewMenu.setAttribute('hidden','');posViewToggle?.setAttribute('aria-expanded','false');}});

  // Product cards: server validates stock first, then Stocky's Beep.wav confirms a successful add.
  $$('form[data-ajax-product-add]').forEach(form=>form.addEventListener('submit',async e=>{
    e.preventDefault(); const btn=form.querySelector('button[type="submit"]'); if(btn?.disabled)return;
    btn?.classList.add('is-loading');
    try{const data=await ajaxPost(form.action,new FormData(form));renderPosCart(data);feedback(data.message||'Product added.','success',true);}
    catch(err){feedback(err.message||'Product could not be added.','error');}
    finally{btn?.classList.remove('is-loading');}
  }));
  document.addEventListener('submit',async e=>{
    const form=e.target.closest('form[data-ajax-cart-update]');if(!form)return;e.preventDefault();const btn=form.querySelector('button[type="submit"]');btn?.setAttribute('disabled','disabled');
    try{const data=await ajaxPost(form.action,new FormData(form));renderPosCart(data);feedback(data.message||'Basket updated.','success');}
    catch(err){feedback(err.message||'Basket could not be updated.','error');}
    finally{btn?.removeAttribute('disabled');}
  });
  $$('form[data-ajax-order-add]').forEach(form=>form.addEventListener('submit',async e=>{
    e.preventDefault(); const btn=form.querySelector('button[type="submit"]'); if(btn?.disabled)return;
    btn?.classList.add('is-loading');
    try{const data=await ajaxPost(form.action,new FormData(form));feedback(data.message||'Item added.','success',true);setTimeout(()=>location.reload(),180);}
    catch(err){feedback(err.message||'Item could not be added.','error');btn?.classList.remove('is-loading');}
  }));

  function ensureScannerModal(){
    let modal=$('#smartposScannerModal'); if(modal)return modal;
    modal=document.createElement('div'); modal.id='smartposScannerModal'; modal.className='scanner-modal hide';
    modal.innerHTML='<div class="scanner-sheet"><div class="scanner-head"><div><strong>Scan QR / Barcode</strong><div class="muted">Point the camera at the code or choose an image file.</div></div><button type="button" class="btn btn-secondary" data-scanner-close>CLOSE</button></div><div id="smartposQrReader"></div><div class="scanner-manual"><label>Or enter barcode / SKU manually</label><div class="scanner-manual-row"><input id="smartposManualCode" autocomplete="off" placeholder="Barcode or SKU"><button class="btn btn-primary" type="button" data-scanner-manual>USE CODE</button></div></div></div>';
    document.body.appendChild(modal); translateDynamic(modal);
    modal.addEventListener('click',e=>{if(e.target===modal||e.target.closest('[data-scanner-close]'))closeScanner();});
    modal.querySelector('[data-scanner-manual]').addEventListener('click',()=>{const code=$('#smartposManualCode').value.trim();if(code)handleScan(code);});
    $('#smartposManualCode').addEventListener('keydown',e=>{if(e.key==='Enter'){e.preventDefault();modal.querySelector('[data-scanner-manual]').click();}});
    return modal;
  }
  let scanButton=null;
  function openScanner(button){
    scanButton=button; scanLocked=false; const modal=ensureScannerModal(); modal.classList.remove('hide'); $('#smartposManualCode').value='';
    if(typeof Html5QrcodeScanner==='undefined'){ $('#smartposQrReader').innerHTML='<div class="callout warning">Camera scanner library could not load. Enter the barcode manually below.</div>';feedback('Camera scanner library could not load.','error');return; }
    try{
      scanner=new Html5QrcodeScanner('smartposQrReader',{fps:10,qrbox:250,rememberLastUsedCamera:true,supportedScanTypes:(window.Html5QrcodeScanType?[Html5QrcodeScanType.SCAN_TYPE_CAMERA,Html5QrcodeScanType.SCAN_TYPE_FILE]:undefined)},false);
      scanner.render((decodedText)=>{if(scanLocked)return;scanLocked=true;handleScan(decodedText);},()=>{});
    }catch(e){ $('#smartposQrReader').innerHTML='<div class="callout warning">Camera scanner is unavailable. Enter the barcode manually below.</div>';feedback('Camera scanner is unavailable. Use manual barcode entry.','error'); }
  }
  function closeScanner(){
    const modal=$('#smartposScannerModal'); if(modal)modal.classList.add('hide');
    if(scanner){try{const p=scanner.clear();if(p&&p.catch)p.catch(()=>{});}catch(e){} scanner=null;}
    scanLocked=false;
  }
  async function handleScan(code){
    if(!scanButton)return;
    const target=scanButton.dataset.scanTarget;
    if(target){const el=$(target);if(el){el.value=code;el.dispatchEvent(new Event('input',{bubbles:true}));el.dispatchEvent(new Event('change',{bubbles:true}));}}
    const action=scanButton.dataset.scanAction||'';
    if(action==='retail-add'){
      const fd=new FormData();fd.append('_token',csrf());fd.append('barcode',code);
      try{const data=await ajaxPost(routeUrl('/sell/add'),fd);renderPosCart(data);feedback(data.message||'Product scanned and added.','success',true);closeScanner();return;}catch(e){feedback(e.message||'Product not found.','error');scanLocked=false;return;}
    }
    if(action==='order-add'){
      const fd=new FormData();fd.append('_token',csrf());fd.append('order_id',scanButton.dataset.orderId||'');fd.append('barcode',code);
      try{const data=await ajaxPost(routeUrl('/orders/add-item'),fd);feedback(data.message||'Item scanned and added.','success',true);closeScanner();setTimeout(()=>location.reload(),180);return;}catch(e){feedback(e.message||'Menu item not found.','error');scanLocked=false;return;}
    }
    if(action==='select-product'){
      const select=$(scanButton.dataset.productSelect||'select[name="product_id"]');
      const fd=new FormData();fd.append('_token',csrf());fd.append('barcode',code);
      try{const data=await ajaxPost(routeUrl('/products/scan'),fd);if(select){select.value=String(data.product.id);select.dispatchEvent(new Event('change',{bubbles:true}));}feedback(data.product.name+' selected.','success',true);closeScanner();return;}catch(e){feedback(e.message||'Product not found.','error');scanLocked=false;return;}
    }
    if(action==='focus-product'){
      const fd=new FormData();fd.append('_token',csrf());fd.append('barcode',code);
      try{const data=await ajaxPost(routeUrl('/products/scan'),fd);closeScanner();const row=document.querySelector('[data-product-row="'+data.product.id+'"]');if(!row)throw new Error('Product is not shown on this screen.');row.scrollIntoView({behavior:'smooth',block:'center'});row.classList.add('scan-highlight');setTimeout(()=>row.classList.remove('scan-highlight'),1800);row.querySelector('input[type=number]')?.focus();feedback(data.product.name+' found.','success',true);return;}catch(e){feedback(e.message||'Product not found.','error');scanLocked=false;return;}
    }
    closeScanner();
    if(target){const el=$(target);if(el){el.focus(); if(el.form && scanButton.dataset.submitOnScan==='1')el.form.submit();}}
  }
  $$('[data-open-scanner]').forEach(btn=>btn.addEventListener('click',()=>openScanner(btn)));

  // Stocky-style hardware barcode scanner: fast keyboard input followed by Enter.
  $$('[data-barcode-enter]').forEach(input=>input.addEventListener('keydown',async e=>{
    if(e.key!=='Enter')return;e.preventDefault();const code=input.value.trim();if(!code){feedback('Enter or scan a barcode.','warning');return;}
    const btn=input.closest('[data-scan-scope]')?.querySelector('[data-open-scanner]')||document.querySelector('[data-open-scanner][data-scan-target="#'+input.id+'"]');
    if(btn){scanButton=btn;scanLocked=true;await handleScan(code);} else input.form?.submit();
  }));

  // Quick category creation directly from the product form.
  const quickCategoryToggle=$('[data-quick-category-toggle]');
  const quickCategoryBox=$('[data-quick-category-box]');
  quickCategoryToggle?.addEventListener('click',()=>{
    if(!quickCategoryBox)return; const open=!quickCategoryBox.hasAttribute('hidden');
    if(open)quickCategoryBox.setAttribute('hidden',''); else{quickCategoryBox.removeAttribute('hidden');quickCategoryBox.querySelector('[data-quick-category-name]')?.focus();}
  });
  $('[data-quick-category-save]')?.addEventListener('click',async e=>{
    const btn=e.currentTarget; const name=$('[data-quick-category-name]')?.value.trim()||''; const nameFr=$('[data-quick-category-name-fr]')?.value.trim()||'';
    if(!name){feedback('Category name is required.','error');return;}
    const fd=new FormData();fd.append('_token',csrf());fd.append('name',name);fd.append('name_fr',nameFr);btn.disabled=true;
    try{const data=await ajaxPost(routeUrl('/categories/quick'),fd);const select=$('#productCategory');if(select&&data.category){let option=Array.from(select.options).find(o=>String(o.value)===String(data.category.id));if(!option){option=document.createElement('option');option.value=String(data.category.id);option.textContent=data.category.name;select.appendChild(option);}select.value=String(data.category.id);select.dispatchEvent(new Event('change',{bubbles:true}));}quickCategoryBox?.setAttribute('hidden','');feedback(data.message||'Category created.','success');}
    catch(err){feedback(err.message||'Category could not be created.','error');}
    finally{btn.disabled=false;}
  });

  // Receive Stock: start with the product's last known cost so the storekeeper enters less data.
  const purchaseProduct=$('[data-purchase-product]');
  const purchaseUnitCost=$('[data-purchase-unit-cost]');
  function syncPurchaseProduct(){if(!purchaseProduct)return;const opt=purchaseProduct.options[purchaseProduct.selectedIndex];if(purchaseUnitCost&&opt&&opt.dataset.cost!==undefined&&purchaseUnitCost.dataset.userChanged!=='1')purchaseUnitCost.value=opt.dataset.cost||'0';}
  purchaseUnitCost?.addEventListener('input',()=>{purchaseUnitCost.dataset.userChanged='1';});
  purchaseProduct?.addEventListener('change',()=>{if(purchaseUnitCost)delete purchaseUnitCost.dataset.userChanged;syncPurchaseProduct();});syncPurchaseProduct();

  // WhatsApp Broadcast is API-free: filters only control the prepared queue.
  const waAudience=$('[data-whatsapp-audience]');
  function syncWhatsAppAudience(){if(!waAudience)return;$$('[data-whatsapp-filter]').forEach(el=>{if(el.dataset.whatsappFilter===waAudience.value)el.removeAttribute('hidden');else el.setAttribute('hidden','');});}
  waAudience?.addEventListener('change',syncWhatsAppAudience);syncWhatsAppAudience();

  // Generic browser validation feedback: do not silently fail required fields.
  $$('form').forEach(form=>form.addEventListener('invalid',e=>{feedback(e.target.validationMessage||'Please check the highlighted field.','error');},{capture:true}));

  if(spLang==='fr'){translateDynamic(document.body);const obs=new MutationObserver(ms=>ms.forEach(m=>m.addedNodes.forEach(n=>{if(n.nodeType===1)translateDynamic(n);else if(n.nodeType===3&&n.parentElement){const v=spT(n.nodeValue);if(v!==n.nodeValue)n.nodeValue=v;}})));obs.observe(document.body,{childList:true,subtree:true});}
  if('serviceWorker' in navigator){addEventListener('load',()=>navigator.serviceWorker.register('service-worker.js').catch(()=>{}));}
})();
