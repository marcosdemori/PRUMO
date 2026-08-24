document.addEventListener('DOMContentLoaded',()=>{
  document.querySelectorAll('.flash').forEach(el=>setTimeout(()=>{el.style.transition='opacity .25s';el.style.opacity='0';setTimeout(()=>el.remove(),300)},4500));

  const type=document.querySelector('[data-order-item-type]');
  const services=document.querySelector('[data-order-service-select]');
  const products=document.querySelector('[data-order-product-select]');
  if(type&&services&&products){
    const sync=()=>{
      const isProduct=type.value==='product';
      services.hidden=isProduct; services.disabled=isProduct; services.name=isProduct?'':'item_id';
      products.hidden=!isProduct; products.disabled=!isProduct; products.name=isProduct?'item_id':'';
    };
    type.addEventListener('change',sync); sync();
  }

  const addPayment=document.querySelector('[data-add-payment]');
  const rows=document.querySelector('[data-payment-rows]');
  if(addPayment&&rows){
    addPayment.addEventListener('click',()=>{
      const count=rows.querySelectorAll('.payment-row').length;
      if(count>=5)return;
      const row=document.createElement('div');
      row.className='payment-row';
      row.innerHTML=`<label>Forma<select name="payments[${count}][method]"><option value="pix">PIX</option><option value="cash">Dinheiro</option><option value="debit_card">Cartão débito</option><option value="credit_card">Cartão crédito</option><option value="other">Outro</option></select></label><label>Valor<input type="number" name="payments[${count}][amount]" min="0.01" step="0.01" required></label><label class="payment-reference">Referência<input name="payments[${count}][reference]" maxlength="120" placeholder="Opcional"></label><button type="button" class="text-action" data-remove-payment>Remover forma</button>`;
      rows.appendChild(row);
    });
    rows.addEventListener('click',e=>{const btn=e.target.closest('[data-remove-payment]');if(btn)btn.closest('.payment-row')?.remove();});
  }

  const checkoutBenefits=document.querySelector('[data-checkout-benefits]');
  if(checkoutBenefits){
    const form=checkoutBenefits.closest('[data-checkout-form]');
    const packageSelect=checkoutBenefits.querySelector('[data-package-benefit]');
    const membershipSelect=checkoutBenefits.querySelector('[data-membership-benefit]');
    const couponSelect=checkoutBenefits.querySelector('[data-coupon-benefit]');
    const pointsInput=checkoutBenefits.querySelector('[data-loyalty-points]');
    const discountOut=checkoutBenefits.querySelector('[data-benefit-discount]');
    const totalOut=checkoutBenefits.querySelector('[data-benefit-total]');
    const paymentTotal=form?.querySelector('[data-payment-total]');
    const primaryPayment=form?.querySelector('[data-primary-payment]');
    const money=value=>new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'}).format(value);
    const recalc=()=>{
      const subtotal=Number(form?.dataset.orderTotal||0);
      const pkg=Number(packageSelect?.selectedOptions[0]?.dataset.discount||0);
      const membership=Number(membershipSelect?.selectedOptions[0]?.dataset.discount||0);
      let discount=Math.max(pkg,membership);
      let remaining=Math.max(0,subtotal-discount);
      const coupon=couponSelect?.selectedOptions[0];
      if(coupon?.value && remaining>=Number(coupon.dataset.min||0)){
        let cv=coupon.dataset.type==='percentage'?remaining*(Number(coupon.dataset.value||0)/100):Number(coupon.dataset.value||0);
        if(coupon.dataset.max)cv=Math.min(cv,Number(coupon.dataset.max));
        cv=Math.min(remaining,Math.max(0,cv)); discount+=cv;remaining-=cv;
      }
      const points=Math.max(0,Math.min(Number(pointsInput?.value||0),Number(checkoutBenefits.dataset.pointsBalance||0)));
      const pv=Number(checkoutBenefits.dataset.pointValue||0);
      const pointValue=Math.min(remaining,points*pv); discount+=pointValue;remaining-=pointValue;
      discount=Math.min(subtotal,discount); const total=Math.max(0,subtotal-discount);
      if(discountOut)discountOut.textContent=money(discount);
      if(totalOut)totalOut.textContent=money(total);
      if(paymentTotal)paymentTotal.textContent=money(total);
      if(primaryPayment){primaryPayment.value=total>0?total.toFixed(2):'';primaryPayment.disabled=total<=0;primaryPayment.required=total>0;}
    };
    packageSelect?.addEventListener('change',()=>{if(packageSelect.value&&membershipSelect)membershipSelect.value='';recalc();});
    membershipSelect?.addEventListener('change',()=>{if(membershipSelect.value&&packageSelect)packageSelect.value='';recalc();});
    couponSelect?.addEventListener('change',recalc); pointsInput?.addEventListener('input',recalc); recalc();
  }

});

document.addEventListener('DOMContentLoaded',()=>{
  const drawer=document.querySelector('[data-mobile-drawer]');
  const backdrop=document.querySelector('[data-mobile-drawer-backdrop]');
  const openers=[...document.querySelectorAll('[data-mobile-menu-open]')];
  const closer=document.querySelector('[data-mobile-menu-close]');
  if(!drawer||!backdrop||openers.length===0)return;
  let lastFocus=null;
  let closeTimer=null;
  const setExpanded=value=>openers.forEach(button=>button.setAttribute('aria-expanded',value?'true':'false'));
  const open=()=>{if(closeTimer){clearTimeout(closeTimer);closeTimer=null;}lastFocus=document.activeElement;backdrop.hidden=false;drawer.classList.add('open');drawer.setAttribute('aria-hidden','false');drawer.removeAttribute('inert');requestAnimationFrame(()=>backdrop.classList.add('open'));document.body.classList.add('drawer-open');setExpanded(true);closer?.focus();};
  const close=()=>{drawer.classList.remove('open');drawer.setAttribute('aria-hidden','true');drawer.setAttribute('inert','');backdrop.classList.remove('open');document.body.classList.remove('drawer-open');setExpanded(false);closeTimer=setTimeout(()=>{backdrop.hidden=true;lastFocus?.focus?.();closeTimer=null;},180);};
  drawer.classList.remove('open');drawer.setAttribute('aria-hidden','true');drawer.setAttribute('inert','');backdrop.classList.remove('open');backdrop.hidden=true;document.body.classList.remove('drawer-open');setExpanded(false);
  openers.forEach(button=>button.addEventListener('click',open)); closer?.addEventListener('click',close); backdrop.addEventListener('click',close);
  drawer.querySelectorAll('a').forEach(link=>link.addEventListener('click',close));
  document.addEventListener('keydown',event=>{if(event.key==='Escape'&&drawer.classList.contains('open'))close();});
  window.addEventListener('pageshow',event=>{if(event.persisted)close();});
});


document.addEventListener('DOMContentLoaded',()=>{
  const money=value=>new Intl.NumberFormat('pt-BR',{style:'currency',currency:'BRL'}).format(value);
  document.querySelectorAll('[data-commission-selection-form]').forEach(form=>{
    const boxes=[...form.querySelectorAll('[data-commission-checkbox]')];
    const count=form.querySelector('[data-commission-selected-count]');
    const total=form.querySelector('[data-commission-selected-total]');
    const all=form.querySelector('[data-commission-select-all]');
    const sync=()=>{
      const selected=boxes.filter(box=>box.checked);
      const amount=selected.reduce((sum,box)=>sum+Number(box.dataset.amount||0),0);
      if(count)count.textContent=String(selected.length);
      if(total)total.textContent=money(amount);
      if(all)all.textContent=selected.length===boxes.length&&boxes.length?'Limpar seleção':'Selecionar todas';
    };
    boxes.forEach(box=>box.addEventListener('change',sync));
    all?.addEventListener('click',()=>{
      const shouldSelect=!boxes.length?false:!boxes.every(box=>box.checked);
      boxes.forEach(box=>{box.checked=shouldSelect;});
      sync();
    });
    sync();
  });
});
