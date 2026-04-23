<?php // assets/modal.php ?>
<link rel="stylesheet" href="/assets/modal.css">
<div class="ux-overlay" id="uxOverlay" hidden aria-hidden="true" style="display:none">
  <div class="ux-modal" role="dialog" aria-modal="true" aria-live="polite">
    <div class="ux-title" id="uxTitle">Processando…</div>

    <div class="ux-state ux-loading" id="uxLoading">
      <div class="ux-spinner"></div>
      <div class="ux-msg" id="uxMsgLoading">Aguarde um instante</div>
    </div>

    <div class="ux-state ux-ok" id="uxOk" hidden>
      <div class="ux-icon ok" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M9 16.2 4.8 12l-1.4 1.4L9 19 21 7l-1.4-1.4z"/></svg>
      </div>
      <div class="ux-msg" id="uxMsgOk">Tudo certo!</div>
    </div>

    <div class="ux-state ux-error" id="uxError" hidden>
      <div class="ux-icon x" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="currentColor"><path d="M18.3 5.7 12 12l6.3 6.3-1.4 1.4L12 13.4 4.3 19.7 2.9 18.3 9.2 12 2.9 5.7 4.3 4.3 10.6 10.6 16.9 4.3z"/></svg>
      </div>
      <div class="ux-msg" id="uxMsgError">Algo deu errado.</div>
    </div>
  </div>
</div>
<script src="/assets/modal.js"></script>
