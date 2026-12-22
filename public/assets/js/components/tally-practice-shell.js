// CLOUD-TALLY: Interactive Gateway of Tally Practice Shell (Sandboxed)
import { e, formatINR } from "../firebase-config.js";

const INDIAN_STATES = [
  "Maharashtra",
  "Karnataka",
  "Delhi",
  "Gujarat",
  "Tamil Nadu",
  "Uttar Pradesh",
  "Telangana",
  "West Bengal",
  "Rajasthan",
  "Madhya Pradesh"
];

const PARENT_GROUPS = [
  "Capital Account",
  "Sundry Debtors",
  "Sundry Creditors",
  "Sales Accounts",
  "Purchase Accounts",
  "Direct Expenses",
  "Indirect Expenses",
  "Indirect Incomes",
  "Bank Accounts",
  "Cash-in-Hand",
  "Duties & Taxes",
  "Fixed Assets"
];

function computeGst(taxableAmount, gstRate, partyState, companyState) {
  const amt = Math.max(0, Number(taxableAmount || 0));
  const rate = Math.max(0, Number(gstRate || 0));
  const tax = Math.round(((amt * rate) / 100) * 100) / 100;
  const sameState = String(partyState || "").trim().toLowerCase() === String(companyState || "").trim().toLowerCase();
  if (rate <= 0 || amt <= 0) {
    return { cgst: 0, sgst: 0, igst: 0, totalTax: 0, totalAmount: amt, isIntra: sameState };
  }
  if (sameState) {
    const half = Math.round((tax / 2) * 100) / 100;
    return { cgst: half, sgst: Math.round((tax - half) * 100) / 100, igst: 0, totalTax: tax, totalAmount: amt + tax, isIntra: true };
  }
  return { cgst: 0, sgst: 0, igst: tax, totalTax: tax, totalAmount: amt + tax, isIntra: false };
}

function buildReportsSummary(sandbox) {
  const ledgers = Array.isArray(sandbox.ledgers) ? sandbox.ledgers : [];
  const vouchers = Array.isArray(sandbox.vouchers) ? sandbox.vouchers : [];

  let salesTotal = 0;
  let purchaseTotal = 0;
  let receiptTotal = 0;
  let paymentTotal = 0;
  let journalTotal = 0;
  let outputTax = 0;
  let inputTax = 0;

  vouchers.forEach((v) => {
    const base = Number(v.taxableAmount ?? v.amount ?? 0);
    const tax = Number(v.cgst || 0) + Number(v.sgst || 0) + Number(v.igst || 0);
    if (v.type === "Sales") {
      salesTotal += base;
      outputTax += tax;
    } else if (v.type === "Purchase") {
      purchaseTotal += base;
      inputTax += tax;
    } else if (v.type === "Receipt") {
      receiptTotal += Number(v.totalAmount ?? base);
    } else if (v.type === "Payment") {
      paymentTotal += Number(v.totalAmount ?? base);
    } else if (v.type === "Journal") {
      journalTotal += Number(v.totalAmount ?? base);
    }
  });

  // Base trial balance rows from ledgers + voucher totals
  const tbRows = [];
  ledgers.forEach((l) => {
    const bal = Number(l.openingBalance || 0);
    if (bal <= 0) return;
    tbRows.push({
      name: `${l.name} (${l.under})`,
      dr: l.balanceType === "Dr" ? bal : 0,
      cr: l.balanceType === "Cr" ? bal : 0
    });
  });

  if (salesTotal > 0) tbRows.push({ name: "Sales Account (Vouchers)", dr: 0, cr: salesTotal });
  if (outputTax > 0) tbRows.push({ name: "Output GST Payable", dr: 0, cr: outputTax });
  if (purchaseTotal > 0) tbRows.push({ name: "Purchase Account (Vouchers)", dr: purchaseTotal, cr: 0 });
  if (inputTax > 0) tbRows.push({ name: "Input GST Credit (ITC)", dr: inputTax, cr: 0 });
  if (receiptTotal > 0) tbRows.push({ name: "Bank/Cash (Receipts)", dr: receiptTotal, cr: 0 });
  if (paymentTotal > 0) tbRows.push({ name: "Expenses / Supplier Payments", dr: paymentTotal, cr: 0 });
  if (journalTotal > 0) {
    tbRows.push({ name: "Journal Debit Adjustment", dr: journalTotal, cr: 0 });
    tbRows.push({ name: "Journal Credit Adjustment", dr: 0, cr: journalTotal });
  }

  // Balancing line so learners see Trial Balance tally concept clearly
  const sumDrRaw = tbRows.reduce((s, r) => s + r.dr, 0);
  const sumCrRaw = tbRows.reduce((s, r) => s + r.cr, 0);
  const diff = Math.round((sumDrRaw - sumCrRaw) * 100) / 100;

  const grossProfit = salesTotal - purchaseTotal;
  const indirectExpenses = paymentTotal + journalTotal;
  const netProfit = grossProfit - indirectExpenses;

  const capitalOpen = ledgers
    .filter((l) => l.under === "Capital Account" && l.balanceType === "Cr")
    .reduce((s, l) => s + Number(l.openingBalance || 0), 0);

  return {
    salesTotal,
    purchaseTotal,
    receiptTotal,
    paymentTotal,
    journalTotal,
    outputTax,
    inputTax,
    grossProfit,
    indirectExpenses,
    netProfit,
    capitalOpen,
    tbRows,
    sumDrRaw,
    sumCrRaw,
    diff
  };
}

export function mountTallyPracticeShell(containerId, options) {
  const host = document.getElementById(containerId);
  if (!host) {
    return {
      updateSandbox: () => {},
      navigate: () => {}
    };
  }

  let sandbox = options.sandbox;
  let activeView = options.initialView || "create-company";
  let activeReport = options.initialReport || "trial-balance";
  let presetVoucherType = options.presetVoucherType || "Sales";
  let inlineNotice = null; // { type: 'success'|'error', text }

  const emitChange = async (nextSandbox, notice = null) => {
    sandbox = nextSandbox;
    inlineNotice = notice;
    render();
    if (typeof options.onSandboxChange === "function") {
      await options.onSandboxChange(sandbox);
    }
  };

  const renderStateOptions = (selected = "") =>
    INDIAN_STATES.map((st) => `<option value="${e(st)}" ${st === selected ? "selected" : ""}>${e(st)}</option>`).join("");

  const renderGroupOptions = (selected = "") => {
    const customNames = (sandbox.groups || []).map((g) => g.name);
    const all = Array.from(new Set([...PARENT_GROUPS, ...customNames]));
    return all.map((g) => `<option value="${e(g)}" ${g === selected ? "selected" : ""}>${e(g)}</option>`).join("");
  };

  const companyName = sandbox.company?.name || "No Company Selected";
  const companyState = sandbox.company?.state || "Maharashtra";
  const currency = sandbox.company?.currency || "₹";

  function renderViewBody() {
    if (activeView === "create-company") {
      const c = sandbox.company || {};
      return `
        <div class="ws-tally-form-card">
          <h4><span>${c.name ? "Alter Company" : "Create Company"}</span><span style="font-size:11px;color:#64748B;">Alt+K</span></h4>
          <form id="wsCompanyForm" class="ws-form-grid">
            <div class="ws-field full">
              <label for="wsCompName">Company Name *</label>
              <input id="wsCompName" type="text" required placeholder="e.g. Shree Ganesh Traders" value="${e(c.name || "")}">
            </div>
            <div class="ws-field">
              <label for="wsCompMail">Mailing Name</label>
              <input id="wsCompMail" type="text" placeholder="Same as Company Name" value="${e(c.mailingName || "")}">
            </div>
            <div class="ws-field">
              <label for="wsCompState">State *</label>
              <select id="wsCompState" required>${renderStateOptions(c.state || "Maharashtra")}</select>
            </div>
            <div class="ws-field">
              <label for="wsCompFY">Financial Year Begins From *</label>
              <input id="wsCompFY" type="date" required value="${e(c.fyStart || "2026-04-01")}">
            </div>
            <div class="ws-field">
              <label for="wsCompCurr">Base Currency Symbol *</label>
              <input id="wsCompCurr" type="text" maxlength="5" required value="${e(c.currency || "₹")}">
            </div>
            <div class="ws-field full" style="flex-direction:row; justify-content:flex-end; gap:8px; margin-top:4px;">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i> Save Company</button>
            </div>
          </form>
        </div>
      `;
    }

    if (activeView === "features") {
      const f = sandbox.features || {};
      return `
        <div class="ws-tally-form-card">
          <h4><span>Company Features (F11)</span><span style="font-size:11px;color:#64748B;">Statutory &amp; Accounting</span></h4>
          <form id="wsFeaturesForm" class="ws-form-grid">
            <div class="ws-field full">
              <label class="ws-check-row">
                <input id="wsFeatGst" type="checkbox" ${f.gstEnabled ? "checked" : ""}>
                <span><strong>Enable Goods and Services Tax (GST)</strong></span>
              </label>
            </div>
            <div class="ws-field full">
              <label for="wsFeatGstin">Sample GSTIN (15 characters)</label>
              <input id="wsFeatGstin" type="text" maxlength="15" placeholder="e.g. 27AABCS1429B1Z5" value="${e(f.gstin || "")}" style="text-transform:uppercase;">
            </div>
            <div class="ws-field full">
              <label class="ws-check-row">
                <input id="wsFeatInv" type="checkbox" ${f.inventoryEnabled ? "checked" : ""}>
                <span><strong>Maintain Accounts with Inventory</strong></span>
              </label>
            </div>
            <div class="ws-field full">
              <label class="ws-check-row">
                <input id="wsFeatBill" type="checkbox" ${f.billWiseEnabled ? "checked" : ""}>
                <span><strong>Enable Bill-wise Entry</strong></span>
              </label>
            </div>
            <div class="ws-field full" style="flex-direction:row; justify-content:flex-end; margin-top:4px;">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i> Save Features</button>
            </div>
          </form>
        </div>
      `;
    }

    if (activeView === "create-group") {
      const groups = sandbox.groups || [];
      return `
        <div class="ws-tally-form-card">
          <h4><span>Group Creation</span><span style="font-size:11px;color:#64748B;">Masters</span></h4>
          <form id="wsGroupForm" class="ws-form-grid">
            <div class="ws-field">
              <label for="wsGrpName">Group Name *</label>
              <input id="wsGrpName" type="text" required placeholder="e.g. Mumbai Customers">
            </div>
            <div class="ws-field">
              <label for="wsGrpUnder">Under *</label>
              <select id="wsGrpUnder" required>${renderGroupOptions("Sundry Debtors")}</select>
            </div>
            <div class="ws-field full" style="flex-direction:row; justify-content:flex-end;">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Save Group</button>
            </div>
          </form>
          <div style="margin-top:14px;">
            <div style="font-size:12px; font-weight:700; color:#475569;">Created Custom Groups (${groups.length})</div>
            ${groups.length === 0 ? `<div style="font-size:12.5px; color:#64748B; padding:8px 0;">Abhi koi custom group nahi bana hai.</div>` : `
              <table class="ws-mini-table">
                <thead><tr><th>Name</th><th>Under</th></tr></thead>
                <tbody>
                  ${groups.map((g) => `<tr><td><strong>${e(g.name)}</strong></td><td>${e(g.under)}</td></tr>`).join("")}
                </tbody>
              </table>
            `}
          </div>
        </div>
      `;
    }

    if (activeView === "create-ledger") {
      const ledgers = sandbox.ledgers || [];
      return `
        <div class="ws-tally-form-card">
          <h4><span>Ledger Creation</span><span style="font-size:11px;color:#64748B;">Masters</span></h4>
          <form id="wsLedgerForm" class="ws-form-grid">
            <div class="ws-field">
              <label for="wsLedName">Ledger Name *</label>
              <input id="wsLedName" type="text" required placeholder="e.g. Capital Account">
            </div>
            <div class="ws-field">
              <label for="wsLedUnder">Under (Group) *</label>
              <select id="wsLedUnder" required>${renderGroupOptions("Capital Account")}</select>
            </div>
            <div class="ws-field">
              <label for="wsLedOpen">Opening Balance (${e(currency)})</label>
              <input id="wsLedOpen" type="number" min="0" step="0.01" value="0">
            </div>
            <div class="ws-field">
              <label for="wsLedType">Dr / Cr</label>
              <select id="wsLedType">
                <option value="Dr">Dr (Debit)</option>
                <option value="Cr" selected>Cr (Credit)</option>
              </select>
            </div>
            <div class="ws-field full">
              <label for="wsLedState">State (Required for Debtors/Creditors)</label>
              <select id="wsLedState">
                <option value="">-- Select State --</option>
                ${renderStateOptions(sandbox.company?.state || "")}
              </select>
            </div>
            <div class="ws-field full" style="flex-direction:row; justify-content:flex-end;">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-plus"></i> Save Ledger</button>
            </div>
          </form>
          <div style="margin-top:14px;">
            <div style="font-size:12px; font-weight:700; color:#475569;">Created Ledgers (${ledgers.length})</div>
            ${ledgers.length === 0 ? `<div style="font-size:12.5px; color:#64748B; padding:8px 0;">Abhi koi ledger nahi bana hai.</div>` : `
              <table class="ws-mini-table">
                <thead><tr><th>Name</th><th>Under</th><th class="num">Opening Bal.</th></tr></thead>
                <tbody>
                  ${ledgers.map((l) => `
                    <tr>
                      <td><strong>${e(l.name)}</strong>${l.state ? ` <span style="font-size:11px;color:#64748B;">(${e(l.state)})</span>` : ""}</td>
                      <td>${e(l.under)}</td>
                      <td class="num">${formatINR(l.openingBalance, currency)} ${e(l.balanceType)}</td>
                    </tr>
                  `).join("")}
                </tbody>
              </table>
            `}
          </div>
        </div>
      `;
    }

    if (activeView === "vouchers") {
      const vouchers = sandbox.vouchers || [];
      const showGst = presetVoucherType === "Sales" || presetVoucherType === "Purchase";
      return `
        <div class="ws-tally-form-card">
          <h4><span>Voucher Entry</span><span style="font-size:11px;color:#64748B;">Sandbox Mode</span></h4>
          <div class="ws-tab-bar">
            ${["Sales", "Purchase", "Receipt", "Payment", "Journal"].map((vt) => {
              const keyMap = { Sales: "F8", Purchase: "F9", Receipt: "F6", Payment: "F5", Journal: "F7" };
              return `<button type="button" class="ws-tab-btn ${presetVoucherType === vt ? "active" : ""}" data-vtype="${vt}">${vt} (${keyMap[vt]})</button>`;
            }).join("")}
          </div>
          <form id="wsVoucherForm" class="ws-form-grid">
            <input type="hidden" id="wsVchType" value="${e(presetVoucherType)}">
            <div class="ws-field">
              <label for="wsVchParty">${presetVoucherType === "Journal" ? "Particulars / Account *" : "Party / Account Name *"}</label>
              <input id="wsVchParty" type="text" required placeholder="${presetVoucherType === "Sales" ? "e.g. Reliance Traders" : presetVoucherType === "Purchase" ? "e.g. TechSource Distributors" : "e.g. Office Rent"}">
            </div>
            <div class="ws-field">
              <label for="wsVchDate">Date *</label>
              <input id="wsVchDate" type="date" required value="${new Date().toISOString().slice(0, 10)}">
            </div>
            <div class="ws-field">
              <label for="wsVchAmt">${showGst ? "Taxable Amount" : "Amount"} (${e(currency)}) *</label>
              <input id="wsVchAmt" type="number" min="1" step="0.01" required placeholder="e.g. 50000">
            </div>
            ${showGst ? `
              <div class="ws-field">
                <label for="wsVchGst">GST Rate (%)</label>
                <select id="wsVchGst">
                  <option value="0">0% (Exempt)</option>
                  <option value="5">5%</option>
                  <option value="12">12%</option>
                  <option value="18" selected>18%</option>
                  <option value="28">28%</option>
                </select>
              </div>
              <div class="ws-field full">
                <label for="wsVchState">Party State (Company State: ${e(sandbox.company?.state || "Maharashtra")})</label>
                <select id="wsVchState">${renderStateOptions(sandbox.company?.state || "Maharashtra")}</select>
              </div>
            ` : ""}
            <div class="ws-field full">
              <label for="wsVchNarration">Narration ${presetVoucherType === "Journal" ? "*" : "(Optional)"}</label>
              <input id="wsVchNarration" type="text" ${presetVoucherType === "Journal" ? "required" : ""} placeholder="Short note about this entry...">
            </div>
            ${showGst ? `<div class="ws-field full"><div id="wsGstPreview" class="ws-gst-preview"><div>CGST<strong>₹ 0.00</strong></div><div>SGST<strong>₹ 0.00</strong></div><div>IGST / Total<strong>₹ 0.00</strong></div></div></div>` : ""}
            <div class="ws-field full" style="flex-direction:row; justify-content:flex-end;">
              <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-floppy-disk"></i> Save ${e(presetVoucherType)} Voucher</button>
            </div>
          </form>
          <div style="margin-top:14px;">
            <div style="font-size:12px; font-weight:700; color:#475569;">Entered Sandbox Vouchers (${vouchers.length})</div>
            ${vouchers.length === 0 ? `<div style="font-size:12.5px; color:#64748B; padding:8px 0;">Abhi koi voucher enter nahi hua hai.</div>` : `
              <table class="ws-mini-table">
                <thead><tr><th>Type</th><th>Party / Account</th><th>State</th><th class="num">Total</th></tr></thead>
                <tbody>
                  ${vouchers.slice().reverse().slice(0, 8).map((v) => `
                    <tr>
                      <td><span class="test-badge">${e(v.type)}</span></td>
                      <td>${e(v.partyName)}</td>
                      <td>${e(v.partyState || "-")}</td>
                      <td class="num"><strong>${formatINR(v.totalAmount ?? v.amount, currency)}</strong></td>
                    </tr>
                  `).join("")}
                </tbody>
              </table>
            `}
          </div>
        </div>
      `;
    }

    // Reports view
    const rep = buildReportsSummary(sandbox);
    const repContent = (() => {
      if (activeReport === "trial-balance") {
        return `
          <div style="font-size:12.5px; color:#475569; margin-bottom:8px;">Sandbox Trial Balance (live from your ledgers &amp; vouchers)</div>
          <table class="ws-mini-table">
            <thead><tr><th>Particulars</th><th class="num">Debit (${e(currency)})</th><th class="num">Credit (${e(currency)})</th></tr></thead>
            <tbody>
              ${rep.tbRows.length === 0 ? `<tr><td colspan="3" style="color:#64748B; text-align:center; padding:14px;">No entries yet — enter ledgers or vouchers in Workshop 2 &amp; 3 to see live numbers!</td></tr>` :
                rep.tbRows.map((r) => `
                  <tr>
                    <td>${e(r.name)}</td>
                    <td class="num">${r.dr > 0 ? formatINR(r.dr, currency) : "-"}</td>
                    <td class="num">${r.cr > 0 ? formatINR(r.cr, currency) : "-"}</td>
                  </tr>
                `).join("")
              }
              <tr style="background:#EFF6FF; font-weight:800;">
                <td>Total</td>
                <td class="num">${formatINR(rep.sumDrRaw, currency)}</td>
                <td class="num">${formatINR(rep.sumCrRaw, currency)}</td>
              </tr>
            </tbody>
          </table>
          ${rep.tbRows.length > 0 && Math.abs(rep.diff) > 0.01 ? `<div style="margin-top:8px; font-size:12px; color:#92400E; background:#FEF9C3; padding:8px 10px; border-radius:6px;">Difference in Opening/Single-sided Sandbox Entries: <strong>${formatINR(Math.abs(rep.diff), currency)}</strong></div>` : ""}
        `;
      }
      if (activeReport === "pnl") {
        return `
          <div style="font-size:12.5px; color:#475569; margin-bottom:8px;">Profit &amp; Loss Account (Sandbox)</div>
          <table class="ws-mini-table">
            <thead><tr><th>Line Item</th><th class="num">Amount (${e(currency)})</th></tr></thead>
            <tbody>
              <tr><td>Sales Revenue (Excl. GST)</td><td class="num" style="color:#16A34A;">${formatINR(rep.salesTotal, currency)}</td></tr>
              <tr><td>Less: Purchases (Excl. GST)</td><td class="num" style="color:#DC2626;">${formatINR(rep.purchaseTotal, currency)}</td></tr>
              <tr style="background:#F8FAFC; font-weight:700;"><td>Gross Profit / (Loss)</td><td class="num">${formatINR(rep.grossProfit, currency)}</td></tr>
              <tr><td>Less: Indirect Expenses (Payments &amp; Journal)</td><td class="num" style="color:#DC2626;">${formatINR(rep.indirectExpenses, currency)}</td></tr>
              <tr style="background:${rep.netProfit >= 0 ? "#DCFCE7" : "#FEF2F2"}; font-weight:800;">
                <td>Net ${rep.netProfit >= 0 ? "Profit" : "Loss"}</td>
                <td class="num">${formatINR(rep.netProfit, currency)}</td>
              </tr>
            </tbody>
          </table>
        `;
      }
      // Balance Sheet
      const netGst = rep.outputTax - rep.inputTax;
      const assetsCash = rep.receiptTotal - rep.paymentTotal;
      return `
        <div style="font-size:12.5px; color:#475569; margin-bottom:8px;">Balance Sheet Snapshot (Sandbox)</div>
        <table class="ws-mini-table">
          <thead><tr><th>Liabilities &amp; Equity</th><th class="num">Amount</th></tr></thead>
          <tbody>
            <tr><td>Capital Account</td><td class="num">${formatINR(rep.capitalOpen, currency)}</td></tr>
            <tr><td>Retained Profit / (Loss)</td><td class="num">${formatINR(rep.netProfit, currency)}</td></tr>
            <tr><td>Net GST Payable / (Credit)</td><td class="num">${formatINR(netGst, currency)}</td></tr>
          </tbody>
        </table>
        <table class="ws-mini-table" style="margin-top:12px;">
          <thead><tr><th>Assets</th><th class="num">Amount</th></tr></thead>
          <tbody>
            <tr><td>Net Cash / Bank Flow (Receipts − Payments)</td><td class="num">${formatINR(assetsCash, currency)}</td></tr>
            <tr><td>Sales Receivable Value</td><td class="num">${formatINR(rep.salesTotal + rep.outputTax, currency)}</td></tr>
          </tbody>
        </table>
      `;
    })();

    return `
      <div class="ws-tally-form-card">
        <h4><span>Financial Reports</span><span style="font-size:11px;color:#64748B;">Display</span></h4>
        <div class="ws-tab-bar">
          <button type="button" class="ws-tab-btn ${activeReport === "trial-balance" ? "active" : ""}" data-report="trial-balance">Trial Balance</button>
          <button type="button" class="ws-tab-btn ${activeReport === "pnl" ? "active" : ""}" data-report="pnl">Profit &amp; Loss</button>
          <button type="button" class="ws-tab-btn ${activeReport === "balance-sheet" ? "active" : ""}" data-report="balance-sheet">Balance Sheet</button>
        </div>
        ${repContent}
      </div>
    `;
  }

  function wireFormHandlers() {
    const companyForm = document.getElementById("wsCompanyForm");
    if (companyForm) {
      companyForm.onsubmit = async (ev) => {
        ev.preventDefault();
        const name = document.getElementById("wsCompName").value.trim();
        const mailingName = document.getElementById("wsCompMail").value.trim() || name;
        const state = document.getElementById("wsCompState").value;
        const fyStart = document.getElementById("wsCompFY").value;
        const curr = document.getElementById("wsCompCurr").value.trim() || "₹";
        if (!name) return;
        await emitChange(
          { ...sandbox, company: { name, mailingName, state, fyStart, currency: curr } },
          { type: "success", text: `Company "${name}" saved in your practice sandbox! Ab left side mein "Check My Work" dabao.` }
        );
      };
    }

    const featuresForm = document.getElementById("wsFeaturesForm");
    if (featuresForm) {
      featuresForm.onsubmit = async (ev) => {
        ev.preventDefault();
        const gstEnabled = document.getElementById("wsFeatGst").checked;
        const gstin = document.getElementById("wsFeatGstin").value.trim().toUpperCase();
        const inventoryEnabled = document.getElementById("wsFeatInv").checked;
        const billWiseEnabled = document.getElementById("wsFeatBill").checked;
        await emitChange(
          { ...sandbox, features: { gstEnabled, gstin, inventoryEnabled, billWiseEnabled } },
          { type: "success", text: "Company Features (F11) saved! Ab 'Check My Work' click karke verify karo." }
        );
      };
    }

    const groupForm = document.getElementById("wsGroupForm");
    if (groupForm) {
      groupForm.onsubmit = async (ev) => {
        ev.preventDefault();
        const name = document.getElementById("wsGrpName").value.trim();
        const under = document.getElementById("wsGrpUnder").value;
        if (!name) return;
        const groups = [...(sandbox.groups || []), { name, under, createdAt: new Date().toISOString() }];
        await emitChange(
          { ...sandbox, groups },
          { type: "success", text: `Group "${name}" saved under "${under}"!` }
        );
      };
    }

    const ledgerForm = document.getElementById("wsLedgerForm");
    if (ledgerForm) {
      ledgerForm.onsubmit = async (ev) => {
        ev.preventDefault();
        const name = document.getElementById("wsLedName").value.trim();
        const under = document.getElementById("wsLedUnder").value;
        const openingBalance = Number(document.getElementById("wsLedOpen").value || 0);
        const balanceType = document.getElementById("wsLedType").value;
        const state = document.getElementById("wsLedState").value;
        if (!name) return;
        const ledgers = [
          ...(sandbox.ledgers || []),
          { name, under, openingBalance, balanceType, state, createdAt: new Date().toISOString() }
        ];
        await emitChange(
          { ...sandbox, ledgers },
          { type: "success", text: `Ledger "${name}" saved under "${under}"!` }
        );
      };
    }

    const voucherForm = document.getElementById("wsVoucherForm");
    if (voucherForm) {
      const updatePreview = () => {
        const prev = document.getElementById("wsGstPreview");
        if (!prev) return;
        const amt = Number(document.getElementById("wsVchAmt")?.value || 0);
        const gst = Number(document.getElementById("wsVchGst")?.value || 0);
        const st = document.getElementById("wsVchState")?.value || companyState;
        const g = computeGst(amt, gst, st, companyState);
        prev.innerHTML = `
          <div>CGST (${g.isIntra ? gst / 2 : 0}%)<strong>${formatINR(g.cgst, currency)}</strong></div>
          <div>SGST (${g.isIntra ? gst / 2 : 0}%)<strong>${formatINR(g.sgst, currency)}</strong></div>
          <div>IGST (${g.isIntra ? 0 : gst}%) / Total<strong>${formatINR(g.igst, currency)} &bull; ${formatINR(g.totalAmount, currency)}</strong></div>
        `;
      };
      ["wsVchAmt", "wsVchGst", "wsVchState"].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener("input", updatePreview);
        if (el) el.addEventListener("change", updatePreview);
      });
      updatePreview();

      voucherForm.onsubmit = async (ev) => {
        ev.preventDefault();
        const type = document.getElementById("wsVchType").value;
        const partyName = document.getElementById("wsVchParty").value.trim();
        const date = document.getElementById("wsVchDate").value;
        const amount = Number(document.getElementById("wsVchAmt").value || 0);
        const gstRate = Number(document.getElementById("wsVchGst")?.value || 0);
        const partyState = document.getElementById("wsVchState")?.value || companyState;
        const narration = document.getElementById("wsVchNarration").value.trim();
        if (!partyName || amount <= 0) return;

        const isGstVoucher = type === "Sales" || type === "Purchase";
        const gstCalc = isGstVoucher
          ? computeGst(amount, gstRate, partyState, companyState)
          : { cgst: 0, sgst: 0, igst: 0, totalAmount: amount };

        const newVoucher = {
          id: `v_${Date.now()}`,
          type,
          partyName,
          date,
          amount,
          taxableAmount: amount,
          gstRate: isGstVoucher ? gstRate : 0,
          partyState: isGstVoucher ? partyState : "",
          companyState,
          cgst: gstCalc.cgst,
          sgst: gstCalc.sgst,
          igst: gstCalc.igst,
          totalAmount: gstCalc.totalAmount,
          narration,
          createdAt: new Date().toISOString()
        };
        const vouchers = [...(sandbox.vouchers || []), newVoucher];
        await emitChange(
          { ...sandbox, vouchers },
          { type: "success", text: `${type} voucher (${formatINR(newVoucher.totalAmount, currency)}) saved! Ab 'Check My Work' click karo.` }
        );
      };
    }

    host.querySelectorAll("[data-vtype]").forEach((btn) => {
      btn.onclick = () => {
        presetVoucherType = btn.dataset.vtype;
        inlineNotice = null;
        render();
      };
    });

    host.querySelectorAll("[data-report]").forEach((btn) => {
      btn.onclick = async () => {
        activeReport = btn.dataset.report;
        const nextViewed = Array.from(new Set([...(sandbox.reportsViewed || []), activeReport]));
        await emitChange({ ...sandbox, reportsViewed: nextViewed }, null);
      };
    });
  }

  function render() {
    host.innerHTML = `
      <div class="ws-tally-shell">
        <div class="tally-header">
          <div>
            <div style="font-weight:800; font-size:15px;">TallyPrime Cloud &bull; Practice Sandbox</div>
            <div style="font-size:11px; opacity:0.85;">Separate from your real mock test data &bull; Safe to experiment</div>
          </div>
          <span class="badge" style="background:rgba(255,255,255,0.18); padding:4px 10px; border-radius:999px; font-size:11px; font-weight:700;">
            ${e(companyName)}
          </span>
        </div>

        <div class="ws-tally-company-bar">
          <div><strong>Current Company:</strong> ${e(companyName)} ${sandbox.company ? `(${e(companyState)})` : ""}</div>
          <div>
            GST: <strong>${sandbox.features?.gstEnabled ? "ON" : "OFF"}</strong> &bull;
            Ledgers: <strong>${(sandbox.ledgers || []).length}</strong> &bull;
            Vouchers: <strong>${(sandbox.vouchers || []).length}</strong>
          </div>
        </div>

        <div class="ws-tally-body">
          ${inlineNotice ? `<div class="ws-feedback ${inlineNotice.type}" style="margin-bottom:12px;"><i class="fa-solid ${inlineNotice.type === "success" ? "fa-circle-check" : "fa-circle-exclamation"}"></i><div>${e(inlineNotice.text)}</div></div>` : ""}

          <div class="ws-tally-grid">
            <div class="ws-tally-gateway-inline">
              <div class="tally-gateway-title">Gateway of Tally</div>
              <div class="tally-section-label">Company &amp; Setup</div>
              <button type="button" class="tally-menu-item" data-ws-view="create-company"><span><u>C</u>reate / Alter Company</span><span>&rsaquo;</span></button>
              <button type="button" class="tally-menu-item" data-ws-view="features"><span><u>F</u>eatures (F11)</span><span>&rsaquo;</span></button>
              <div class="tally-section-label">Masters</div>
              <button type="button" class="tally-menu-item" data-ws-view="create-group"><span><u>G</u>roup (Create)</span><span>&rsaquo;</span></button>
              <button type="button" class="tally-menu-item" data-ws-view="create-ledger"><span><u>L</u>edger (Create)</span><span>&rsaquo;</span></button>
              <div class="tally-section-label">Transactions</div>
              <button type="button" class="tally-menu-item" data-ws-view="vouchers"><span><u>V</u>ouchers (F5-F9)</span><span>&rsaquo;</span></button>
              <div class="tally-section-label">Reports</div>
              <button type="button" class="tally-menu-item" data-ws-view="reports"><span><u>R</u>eports (TB / P&amp;L / BS)</span><span>&rsaquo;</span></button>
            </div>

            <div>${renderViewBody()}</div>
          </div>
        </div>

        <div class="ws-tally-sandbox-bar">
          <span><i class="fa-solid fa-shield-halved"></i> Stored safely in your personal workshop sandbox</span>
          <button type="button" id="wsResetSandboxBtn" class="btn btn-outline btn-sm" style="color:#DC2626; border-color:#FECACA;">
            <i class="fa-solid fa-rotate-left"></i> Reset Workshop Data
          </button>
        </div>
      </div>
    `;

    host.querySelectorAll("[data-ws-view]").forEach((btn) => {
      btn.onclick = async () => {
        activeView = btn.dataset.wsView;
        inlineNotice = null;
        if (activeView === "reports") {
          const nextViewed = Array.from(new Set([...(sandbox.reportsViewed || []), activeReport]));
          await emitChange({ ...sandbox, reportsViewed: nextViewed }, null);
          return;
        }
        render();
      };
    });

    const resetBtn = document.getElementById("wsResetSandboxBtn");
    if (resetBtn) {
      resetBtn.onclick = async () => {
        if (!window.confirm("Reset all sandbox practice data (company, ledgers, vouchers)? Real mock test data will NOT be touched.")) {
          return;
        }
        if (typeof options.onResetSandbox === "function") {
          await options.onResetSandbox();
        }
      };
    }

    wireFormHandlers();
  }

  render();

  return {
    updateSandbox(nextSandbox) {
      sandbox = nextSandbox;
      render();
    },
    async navigate(view, opts = {}) {
      if (view) activeView = view;
      if (opts.presetVoucherType) presetVoucherType = opts.presetVoucherType;
      if (opts.presetReport) {
        activeReport = opts.presetReport;
        const nextViewed = Array.from(new Set([...(sandbox.reportsViewed || []), activeReport]));
        sandbox = { ...sandbox, reportsViewed: nextViewed };
        if (typeof options.onSandboxChange === "function") {
          await options.onSandboxChange(sandbox);
        }
      }
      inlineNotice = null;
      render();
    }
  };
}
