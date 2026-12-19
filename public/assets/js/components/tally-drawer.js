export function mountTallyDrawer(containerId) {
  const host = document.getElementById(containerId);
  if (!host) return { open: () => {}, close: () => {} };

  host.innerHTML = `
    <div id="tallyBackdrop" class="drawer-backdrop">
      <div class="tally-drawer">
        <div class="tally-header">
          <div>
            <div style="font-weight:800; font-size:15px;">TallyPrime Cloud</div>
            <div style="font-size:11px; opacity:0.85;">Practice Workspace (Phase 3 Preview)</div>
          </div>
          <button id="closeTallyBtn" class="btn btn-sm" style="background:rgba(255,255,255,0.15); color:#fff;">
            <i class="fa-solid fa-xmark"></i> Close
          </button>
        </div>
        <div class="tally-gateway">
          <div class="tally-gateway-title">Gateway of Tally</div>
          <div class="tally-section-label">Masters</div>
          <button class="tally-menu-item" data-tally="Create"><span><u>C</u>reate</span><span>&rsaquo;</span></button>
          <button class="tally-menu-item" data-tally="Alter"><span><u>A</u>lter</span><span>&rsaquo;</span></button>
          <div class="tally-section-label">Transactions</div>
          <button class="tally-menu-item" data-tally="Vouchers"><span><u>V</u>ouchers</span><span>&rsaquo;</span></button>
          <div class="tally-section-label">Utilities &amp; Reports</div>
          <button class="tally-menu-item" data-tally="Display"><span><u>D</u>isplay More Reports</span><span>&rsaquo;</span></button>
          <button class="tally-menu-item" data-tally="Reports"><span><u>R</u>eports (Balance Sheet / P&amp;L)</span><span>&rsaquo;</span></button>
          <button class="tally-menu-item" id="tallyQuitBtn"><span><u>Q</u>uit</span><span>Esc</span></button>
        </div>
        <div id="tallyStatusBox" style="margin:0 20px; padding:12px 14px; background:#FEF9C3; border:1px solid #FDE047; border-radius:8px; font-size:12.5px; color:#854D0E;">
          Interactive Gateway of Tally shell ready. Full voucher &amp; ledger simulation will unlock in <strong>Phase 3</strong>.
        </div>
      </div>
    </div>
  `;

  const backdrop = document.getElementById("tallyBackdrop");
  const statusBox = document.getElementById("tallyStatusBox");
  const close = () => backdrop.classList.remove("open");
  const open = () => backdrop.classList.add("open");

  document.getElementById("closeTallyBtn").onclick = close;
  document.getElementById("tallyQuitBtn").onclick = close;
  backdrop.onclick = (ev) => {
    if (ev.target === backdrop) close();
  };

  host.querySelectorAll("[data-tally]").forEach((btn) => {
    btn.onclick = () => {
      statusBox.innerHTML = `Selected <strong>${btn.dataset.tally}</strong> — full interactive Tally screen will be connected in Phase 3.`;
    };
  });

  return { open, close };
}
