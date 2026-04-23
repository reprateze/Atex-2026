(function () {
  function pickEls() {
    const overlays = document.querySelectorAll('#uxOverlay');
    const overlay = overlays[overlays.length - 1] || null;
    return overlay ? {
      overlay,
      title:   overlay.querySelector('#uxTitle'),
      loading: overlay.querySelector('#uxLoading'),
      ok:      overlay.querySelector('#uxOk'),
      error:   overlay.querySelector('#uxError'),
      msgL:    overlay.querySelector('#uxMsgLoading'),
      msgO:    overlay.querySelector('#uxMsgOk'),
      msgE:    overlay.querySelector('#uxMsgError'),
    } : {};
  }

  let autoTimer=null, safetyTimer=null;
  const clearTimers = ()=>{ if(autoTimer){clearTimeout(autoTimer);autoTimer=null} if(safetyTimer){clearTimeout(safetyTimer);safetyTimer=null} };

  function setOpen(el, open){
    if(!el) return;
    el.classList.toggle('is-open', open);
    el.hidden = !open;
    el.setAttribute('aria-hidden', String(!open));
    el.style.display = open ? 'flex' : 'none';
  }

  function setState(state, { title, message, autocloseMs, safetyMs = 15000 } = {}) {
    const el = pickEls();
    if (!el.overlay) return;

    el.title.textContent = title ?? (state==='loading' ? 'Processando…' : state==='success' ? 'Tudo certo!' : 'Ops!');
    if (message){ el.msgL.textContent = message; el.msgO.textContent = message; el.msgE.textContent = message; }

    setOpen(el.overlay, true);
    el.loading.hidden = state !== 'loading';
    el.ok.hidden      = state !== 'success';
    el.error.hidden   = state !== 'error';

    clearTimers();
    if (state === 'loading') {
      safetyTimer = setTimeout(()=> setState('error', { title:'Tempo esgotado', message:'Tente novamente.' }), safetyMs);
    }
    const closeMs = (typeof autocloseMs === 'number')
    ? autocloseMs
    : (state === 'success' ? 1200 : state === 'error' ? 1800 : null);

    if (closeMs) {
    autoTimer = setTimeout(hide, closeMs);
    }
  }

  function show(s, o){ setState(s,o); }
  function loading(o){ show('loading',o); }
  function success(o){ clearTimers(); show('success',o); }
  function error(o){ clearTimers(); show('error',o); }
  function hide(){
    const el = pickEls();
    if (!el.overlay) return;
    clearTimers();
    setOpen(el.overlay, false);
  }

  // fecha clicando fora do card
  document.addEventListener('click', (ev)=>{
    const el = pickEls();
    if (!el.overlay || el.overlay.hidden) return;
    if (ev.target === el.overlay) hide();
  });
  // fecha com ESC
  window.addEventListener('keydown', (ev)=>{
    const el = pickEls();
    if (ev.key === 'Escape' && el.overlay && !el.overlay.hidden) hide();
  });

  // garante que sempre inicia fechado ao carregar a página
  document.addEventListener('DOMContentLoaded', ()=>{
    const el = pickEls();
    if (el.overlay) setOpen(el.overlay, false);
  });

  // CONFIRM dinâmico: cria o conteúdo na hora e remove depois
    function confirm({ 
        title = 'Confirmação', 
        message = 'Tem certeza?',
        okText = 'Confirmar', 
        cancelText = 'Cancelar',
        danger = false
        } = {}) {
        return new Promise((resolve) => {
            // pega o último overlay/modal
            const overlays = document.querySelectorAll('#uxOverlay');
            const overlay = overlays[overlays.length - 1] || null;
            if (!overlay) return resolve(false);

            const modal = overlay.querySelector('.ux-modal');
            const titleEl = overlay.querySelector('#uxTitle');
            const loading = overlay.querySelector('#uxLoading');
            const okState = overlay.querySelector('#uxOk');
            const errState = overlay.querySelector('#uxError');

            // esconde outros estados
            loading.hidden = true; okState.hidden = true; errState.hidden = true;

            // monta box de confirmação (dinâmico)
            const box = document.createElement('div');
            box.className = 'ux-confirm-box';
            box.innerHTML = `
            <div class="ux-msg" style="margin-bottom:14px;">${message}</div>
            <div class="ux-actions">
                <!-- Apagar à esquerda -->
                <button type="button" class="ux-btn ${danger ? 'danger' : ''}" data-act="ok">${okText}</button>
                <!-- Cancelar à direita -->
                <button type="button" class="ux-btn" data-act="cancel">${cancelText}</button>
            </div>
            `;

            // estilos mínimos inline para não depender de CSS extra
            box.style.marginTop = '6px';
            box.querySelector('.ux-actions').style.display = 'flex';
            box.querySelector('.ux-actions').style.gap = '10px';
            box.querySelector('.ux-actions').style.justifyContent = 'center';
            box.querySelectorAll('.ux-btn').forEach(btn => {
            btn.style.border = 'none';
            btn.style.minWidth = '110px';
            btn.style.borderRadius = '10px';
            btn.style.padding = '10px 16px';
            btn.style.cursor = 'pointer';
            btn.style.fontWeight = '700';
            btn.style.background = '#e5f0ff';
            btn.style.color = '#0f3d99';
            });
            const okBtn = box.querySelector('[data-act="ok"]');
            const noBtn = box.querySelector('[data-act="cancel"]');
            if (danger) { okBtn.style.background = '#fee2e2'; okBtn.style.color = '#991b1b'; }

            titleEl.textContent = title;

            modal.appendChild(box);

            // abre overlay
            overlay.classList.add('is-open');
            overlay.hidden = false;
            overlay.style.display = 'flex';
            overlay.setAttribute('aria-hidden', 'false');

            // handlers
            const onOk = () => done(true);
            const onNo = () => done(false);
            const onBackdrop = (ev) => { if (ev.target === overlay) done(false); };
            const onEsc = (ev) => { if (ev.key === 'Escape') done(false); };

            okBtn.addEventListener('click', onOk);
            noBtn.addEventListener('click', onNo);
            overlay.addEventListener('click', onBackdrop);
            window.addEventListener('keydown', onEsc);

            function done(val){
            okBtn.removeEventListener('click', onOk);
            noBtn.removeEventListener('click', onNo);
            overlay.removeEventListener('click', onBackdrop);
            window.removeEventListener('keydown', onEsc);
            box.remove();
            overlay.classList.remove('is-open');
            overlay.hidden = true;
            overlay.style.display = 'none';
            overlay.setAttribute('aria-hidden', 'true');
            resolve(val);
            }
        });
    }

    window.Modal = Object.assign(window.Modal || {}, { show, loading, success, error, hide, confirm });
})();
