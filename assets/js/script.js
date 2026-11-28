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
    if((m=core.match(/^(\d+) customer birthday reminder(s?)\.$/i)))return lead+m[1]+' rappel'+(Number(m[1])===1?'':'s')+' dÃ¢â‚¬â„¢anniversaire client.'+trail;
    if((m=core.match(/^In (\d+) day(s?)$/i)))return lead+'Dans '+m[1]+' jour'+(Number(m[1])===1?'':'s')+trail;
    if((m=core.match(/^Customer selected:\s*(.+)$/i)))return lead+'Client sÃƒÂ©lectionnÃƒÂ© : '+m[1]+trail;
    if((m=core.match(/^Low stock\. Only ([\d., ]+) (.+) available\.?$/i)))return lead+'Stock faible. Seulement '+m[1]+' '+m[2]+' disponible(s).'+trail;
    if((m=core.match(/^OUT OF STOCK\. (.+) cannot be sold until stock is received\.$/i)))return lead+'RUPTURE DE STOCK. '+m[1]+' ne peut pas ÃƒÂªtre vendu avant rÃƒÂ©ception de nouveau stock.'+trail;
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
        $$('[data-pos-current-customer]').forEach(el=>el.textContent=data.customer?.name||selectedText.split(' Ã‚Â· ')[0]);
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
        const info=document.createElement('div');const strong=document.createElement('strong');strong.textContent=item.name;const meta=document.createElement('div');meta.className='muted';meta.textContent=(item.price_text||item.price)+' Ãƒâ€” '+(item.qty_text||item.qty);info.append(strong,meta);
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
    const lastItem=data.items.length?data.items[data.items.length-1]:null; $$('[data-pos-dock-last]').forEach(el=>el.textContent=lastItem?'Ã‚Â· '+lastItem.name:'');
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
  if('serviceWorker' in navigator){addEventListener('load',()=>navigator.serviceWorker.getRegistrations().then(regs=>regs.forEach(r=>r.unregister())).catch(()=>{}));}
})();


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

// Sidebar toggle (mobile/tablette uniquement)
(function(){
  if(window.innerWidth >= 1024) return;
  const toggle = document.querySelector('[data-sidebar-toggle]');
  const closeBtn = document.querySelector('[data-sidebar-close-btn]');
  const sidebar = document.getElementById('smartposSidebar');
  const backdrop = document.getElementById('smartposSidebarBackdrop');
  if(!toggle || !sidebar) return;
  function open(){
    sidebar.classList.add('open');
    if(backdrop) backdrop.classList.add('open');
    toggle.setAttribute('aria-expanded','true');
  }
  function close(){
    sidebar.classList.remove('open');
    if(backdrop) backdrop.classList.remove('open');
    toggle.setAttribute('aria-expanded','false');
  }
  toggle.addEventListener('click', open);
  if(closeBtn) closeBtn.addEventListener('click', close);
  if(backdrop) backdrop.addEventListener('click', close);
})();

