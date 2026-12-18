import {
  auth,
  db,
  onAuthStateChanged,
  signOut,
  collection,
  doc,
  getDocs,
  addDoc,
  updateDoc,
  deleteDoc,
  companySubCol,
  ensureUserAndSeedDemo,
  seedDemoCompany,
  getUserProfile,
  e,
  formatINR
} from "./firebase-config.js";

const state = {
  user: null,
  profile: null,
  companies: [],
  activeCompany: null,
  view: "dashboard",
  data: {
    ledgers: [],
    parties: [],
    products: [],
    invoices: [],
    purchases: [],
    bank_accounts: [],
    journal_entries: [],
    payments: []
  }
};

function toast(msg) {
  const el = document.getElementById("toast");
  el.textContent = msg;
  el.style.display = "block";
  setTimeout(() => { el.style.display = "none"; }, 3000);
}

function openModal(title, html) {
  document.getElementById("modalTitle").textContent = title;
  document.getElementById("modalBody").innerHTML = html;
  document.getElementById("modalBackdrop").classList.add("open");
}

function closeModal() {
  document.getElementById("modalBackdrop").classList.remove("open");
}

document.getElementById("modalClose").onclick = closeModal;
document.getElementById("modalBackdrop").onclick = (ev) => {
  if (ev.target.id === "modalBackdrop") closeModal();
};

document.getElementById("logoutBtn").onclick = async () => {
  await signOut(auth);
  window.location.href = "/login.html";
};

document.getElementById("quickSaleBtn").onclick = () => openInvoiceModal();

async function loadCompaniesAndActive() {
  const snap = await getDocs(collection(db, "users", state.user.uid, "companies"));
  state.companies = snap.docs.map((d) => ({ id: d.id, ...d.data() }));
  const preferredId = state.profile?.active_company_id;
  state.activeCompany =
    state.companies.find((c) => c.id === preferredId) ||
    state.companies.find((c) => c.is_default) ||
    state.companies[0] ||
    null;

  const sel = document.getElementById("companySwitcher");
  sel.innerHTML = state.companies
    .map((c) => `<option value="${e(c.id)}" ${c.id === state.activeCompany?.id ? "selected" : ""}>${e(c.name)}</option>`)
    .join("");
  document.getElementById("companySubtitle").textContent = state.activeCompany
    ? `GSTIN: ${state.activeCompany.gstin || "Unregistered"} | ${state.activeCompany.state || ""}`
    : "No company selected";
}

document.getElementById("companySwitcher").onchange = async (ev) => {
  const cid = ev.target.value;
  await updateDoc(doc(db, "users", state.user.uid), { active_company_id: cid });
  state.profile.active_company_id = cid;
  await loadCompaniesAndActive();
  await loadCompanyData();
  renderView();
  toast("Switched active company");
};

async function loadCompanyData() {
  if (!state.activeCompany) return;
  const uid = state.user.uid;
  const cid = state.activeCompany.id;
  const cols = Object.keys(state.data);
  const snaps = await Promise.all(cols.map((c) => getDocs(companySubCol(uid, cid, c))));
  cols.forEach((c, idx) => {
    state.data[c] = snaps[idx].docs.map((d) => ({ id: d.id, ...d.data() }));
  });
}

function setActiveNav(view) {
  state.view = view;
  document.querySelectorAll("#sidebarMenu .sidebar-link").forEach((a) => {
    a.classList.toggle("active", a.dataset.view === view);
  });
  const titles = {
    dashboard: "Dashboard",
    companies: "Companies",
    ledgers: "Ledgers & Accounts",
    journal: "Journal Entries",
    banking: "Banking & Cash",
    sales: "Sales Invoices",
    purchases: "Purchase Bills",
    parties: "Parties (Customers & Suppliers)",
    inventory: "Inventory & Stock",
    gst: "GST Returns & Tax",
    reports: "Financial Reports",
    settings: "Company Settings"
  };
  document.getElementById("pageTitle").textContent = titles[view] || "Cloud-Tally";
}

document.querySelectorAll("#sidebarMenu .sidebar-link").forEach((a) => {
  a.onclick = (ev) => {
    ev.preventDefault();
    setActiveNav(a.dataset.view);
    renderView();
  };
});

function cur() {
  return state.activeCompany?.currency_symbol || "₹";
}

function renderView() {
  const container = document.getElementById("appContent");
  const views = {
    dashboard: renderDashboard,
    companies: renderCompanies,
    ledgers: renderLedgers,
    journal: renderJournal,
    banking: renderBanking,
    sales: renderSales,
    purchases: renderPurchases,
    parties: renderParties,
    inventory: renderInventory,
    gst: renderGST,
    reports: renderReports,
    settings: renderSettings
  };
  (views[state.view] || renderDashboard)(container);
}

function renderDashboard(el) {
  const totalSales = state.data.invoices.reduce((s, i) => s + Number(i.total_amount || 0), 0);
  const totalPurchases = state.data.purchases.reduce((s, p) => s + Number(p.total_amount || 0), 0);
  const totalBank = state.data.bank_accounts.reduce((s, b) => s + Number(b.current_balance || 0), 0);
  const expenses = state.data.ledgers
    .filter((l) => l.group_type === "Expenses" && l.name !== "Purchase Account")
    .reduce((s, l) => s + Number(l.current_balance || 0), 0);
  const netProfit = totalSales - totalPurchases - expenses;
  const lowStock = state.data.products.filter((p) => Number(p.stock_qty) <= Number(p.reorder_level || 5));

  el.innerHTML = `
    <div class="kpi-grid">
      <div class="kpi-card"><div class="kpi-label">Total Sales Revenue</div><div class="kpi-value">${formatINR(totalSales, cur())}</div></div>
      <div class="kpi-card"><div class="kpi-label">Purchase Bills</div><div class="kpi-value">${formatINR(totalPurchases, cur())}</div></div>
      <div class="kpi-card"><div class="kpi-label">Net Operating Profit</div><div class="kpi-value" style="color:${netProfit >= 0 ? "#10B981" : "#EF4444"};">${formatINR(netProfit, cur())}</div></div>
      <div class="kpi-card"><div class="kpi-label">Bank &amp; Cash Balance</div><div class="kpi-value" style="color:#2563EB;">${formatINR(totalBank, cur())}</div></div>
    </div>
    <div class="panel">
      <div class="panel-header">
        <h3 style="margin:0;">Recent Sales Invoices</h3>
        <button class="btn btn-primary btn-sm" id="dashNewInv">+ Create Invoice</button>
      </div>
      <table class="data-table">
        <thead><tr><th>Invoice #</th><th>Date</th><th>Customer</th><th>Amount</th><th>Status</th></tr></thead>
        <tbody>
          ${state.data.invoices.slice(0, 5).map((i) => `
            <tr>
              <td><strong>${e(i.invoice_number)}</strong></td>
              <td>${e(i.date)}</td>
              <td>${e(i.party_name)}</td>
              <td>${formatINR(i.total_amount, cur())}</td>
              <td><span class="pill pill-${e(i.status)}">${e(i.status)}</span></td>
            </tr>`).join("") || '<tr><td colspan="5">No invoices yet.</td></tr>'}
        </tbody>
      </table>
    </div>
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Low Stock Alerts (${lowStock.length})</h3></div>
      <table class="data-table">
        <thead><tr><th>Product</th><th>SKU</th><th>Current Stock</th><th>Reorder Level</th></tr></thead>
        <tbody>
          ${lowStock.map((p) => `<tr><td>${e(p.name)}</td><td>${e(p.sku)}</td><td style="color:#DC2626;font-weight:700;">${p.stock_qty} ${e(p.unit)}</td><td>${p.reorder_level}</td></tr>`).join("") || '<tr><td colspan="4">All products sufficiently stocked.</td></tr>'}
        </tbody>
      </table>
    </div>
  `;
  document.getElementById("dashNewInv").onclick = () => openInvoiceModal();
}

function renderCompanies(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header">
        <h3 style="margin:0;">Your Companies</h3>
        <button class="btn btn-primary btn-sm" id="addCompBtn">+ Add Company</button>
      </div>
      <table class="data-table">
        <thead><tr><th>Name</th><th>GSTIN</th><th>State</th><th>Currency</th><th>Action</th></tr></thead>
        <tbody>
          ${state.companies.map((c) => `
            <tr>
              <td><strong>${e(c.name)}</strong> ${c.id === state.activeCompany?.id ? '<span class="pill pill-paid">Active</span>' : ""}</td>
              <td>${e(c.gstin || "-")}</td>
              <td>${e(c.state || "-")}</td>
              <td>${e(c.currency_symbol || "₹")}</td>
              <td><button class="btn btn-outline btn-sm switch-comp" data-id="${e(c.id)}">Switch</button></td>
            </tr>`).join("")}
        </tbody>
      </table>
    </div>`;
  document.querySelectorAll(".switch-comp").forEach((b) => {
    b.onclick = async () => {
      await updateDoc(doc(db, "users", state.user.uid), { active_company_id: b.dataset.id });
      state.profile.active_company_id = b.dataset.id;
      await loadCompaniesAndActive();
      await loadCompanyData();
      renderView();
    };
  });
  document.getElementById("addCompBtn").onclick = () => {
    openModal("Create New Company", `
      <form id="compForm">
        <div class="form-group"><label class="form-label">Company Name</label><input class="form-control" name="name" required></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">GSTIN</label><input class="form-control" name="gstin"></div>
          <div class="form-group"><label class="form-label">State</label><input class="form-control" name="state" value="Maharashtra"></div>
        </div>
        <div class="form-group"><label class="form-label">Address</label><input class="form-control" name="address"></div>
        <button class="btn btn-primary" type="submit">Create Company</button>
      </form>`);
    document.getElementById("compForm").onsubmit = async (ev) => {
      ev.preventDefault();
      const fd = new FormData(ev.target);
      const ref = await addDoc(collection(db, "users", state.user.uid, "companies"), {
        name: fd.get("name"), gstin: fd.get("gstin"), state: fd.get("state"),
        address: fd.get("address"), currency_symbol: "₹", is_default: false, created_at: new Date().toISOString()
      });
      await updateDoc(doc(db, "users", state.user.uid), { active_company_id: ref.id });
      state.profile.active_company_id = ref.id;
      closeModal();
      await loadCompaniesAndActive();
      await loadCompanyData();
      renderView();
      toast("Company created");
    };
  };
}

function renderLedgers(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Chart of Accounts</h3><button class="btn btn-primary btn-sm" id="addLedgerBtn">+ New Ledger</button></div>
      <table class="data-table">
        <thead><tr><th>Ledger Name</th><th>Group</th><th>Type</th><th>Current Balance</th></tr></thead>
        <tbody>
          ${state.data.ledgers.map((l) => `<tr><td><strong>${e(l.name)}</strong></td><td>${e(l.group_name)}</td><td>${e(l.group_type)}</td><td>${formatINR(l.current_balance, cur())} ${e(l.balance_type)}</td></tr>`).join("")}
        </tbody>
      </table>
    </div>`;
  document.getElementById("addLedgerBtn").onclick = () => {
    openModal("Create Ledger", `
      <form id="ledgerForm">
        <div class="form-group"><label class="form-label">Ledger Name</label><input class="form-control" name="name" required></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Group Name</label><input class="form-control" name="group_name" value="Indirect Expenses" required></div>
          <div class="form-group"><label class="form-label">Category</label><select class="form-control" name="group_type"><option>Assets</option><option>Liabilities</option><option>Income</option><option>Expenses</option></select></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Opening Balance</label><input type="number" step="0.01" class="form-control" name="opening_balance" value="0"></div>
          <div class="form-group"><label class="form-label">Dr/Cr</label><select class="form-control" name="balance_type"><option>Dr</option><option>Cr</option></select></div>
        </div>
        <button class="btn btn-primary" type="submit">Save Ledger</button>
      </form>`);
    document.getElementById("ledgerForm").onsubmit = async (ev) => {
      ev.preventDefault();
      const fd = new FormData(ev.target);
      const bal = Number(fd.get("opening_balance") || 0);
      await addDoc(companySubCol(state.user.uid, state.activeCompany.id, "ledgers"), {
        name: fd.get("name"), group_name: fd.get("group_name"), group_type: fd.get("group_type"),
        opening_balance: bal, current_balance: bal, balance_type: fd.get("balance_type")
      });
      closeModal(); await loadCompanyData(); renderView(); toast("Ledger added");
    };
  };
}

function renderJournal(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Journal Entries</h3><button class="btn btn-primary btn-sm" id="addJvBtn">+ New Journal Entry</button></div>
      <table class="data-table">
        <thead><tr><th>Voucher #</th><th>Date</th><th>Narration</th><th>Amount</th></tr></thead>
        <tbody>
          ${state.data.journal_entries.map((j) => `<tr><td><strong>${e(j.voucher_no)}</strong></td><td>${e(j.date)}</td><td>${e(j.narration)}</td><td>${formatINR(j.total_amount, cur())}</td></tr>`).join("") || '<tr><td colspan="4">No journal entries.</td></tr>'}
        </tbody>
      </table>
    </div>`;
  document.getElementById("addJvBtn").onclick = () => {
    const opts = state.data.ledgers.map((l) => `<option value="${e(l.name)}">${e(l.name)}</option>`).join("");
    openModal("New Double-Entry Journal", `
      <form id="jvForm">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Voucher No</label><input class="form-control" name="voucher_no" value="JV-${Date.now().toString().slice(-4)}" required></div>
          <div class="form-group"><label class="form-label">Date</label><input type="date" class="form-control" name="date" value="${new Date().toISOString().slice(0,10)}" required></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Debit Ledger</label><select class="form-control" name="dr_ledger">${opts}</select></div>
          <div class="form-group"><label class="form-label">Credit Ledger</label><select class="form-control" name="cr_ledger">${opts}</select></div>
        </div>
        <div class="form-group"><label class="form-label">Amount (₹)</label><input type="number" step="0.01" class="form-control" name="amount" required></div>
        <div class="form-group"><label class="form-label">Narration</label><input class="form-control" name="narration" required></div>
        <button class="btn btn-primary" type="submit">Post Journal Entry</button>
      </form>`);
    document.getElementById("jvForm").onsubmit = async (ev) => {
      ev.preventDefault();
      const fd = new FormData(ev.target);
      const amt = Number(fd.get("amount"));
      await addDoc(companySubCol(state.user.uid, state.activeCompany.id, "journal_entries"), {
        voucher_no: fd.get("voucher_no"), date: fd.get("date"), narration: fd.get("narration"),
        items: [{ ledger_name: fd.get("dr_ledger"), debit: amt, credit: 0 }, { ledger_name: fd.get("cr_ledger"), debit: 0, credit: amt }],
        total_amount: amt
      });
      closeModal(); await loadCompanyData(); renderView(); toast("Journal entry posted");
    };
  };
}

function renderBanking(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Bank &amp; Cash Accounts</h3><button class="btn btn-primary btn-sm" id="addBankBtn">+ Add Account</button></div>
      <table class="data-table">
        <thead><tr><th>Account Name</th><th>Account No</th><th>IFSC</th><th>Type</th><th>Balance</th></tr></thead>
        <tbody>
          ${state.data.bank_accounts.map((b) => `<tr><td><strong>${e(b.bank_name)}</strong></td><td>${e(b.account_number)}</td><td>${e(b.ifsc)}</td><td>${e(b.account_type)}</td><td><strong>${formatINR(b.current_balance, cur())}</strong></td></tr>`).join("")}
        </tbody>
      </table>
    </div>`;
  document.getElementById("addBankBtn").onclick = () => {
    openModal("Add Bank / Cash Account", `
      <form id="bankForm">
        <div class="form-group"><label class="form-label">Account / Bank Name</label><input class="form-control" name="bank_name" required></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Account Number</label><input class="form-control" name="account_number" required></div>
          <div class="form-group"><label class="form-label">IFSC</label><input class="form-control" name="ifsc" value="-"></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Type</label><select class="form-control" name="account_type"><option>Bank</option><option>Cash</option></select></div>
          <div class="form-group"><label class="form-label">Opening Balance</label><input type="number" step="0.01" class="form-control" name="opening_balance" value="0"></div>
        </div>
        <button class="btn btn-primary" type="submit">Save Account</button>
      </form>`);
    document.getElementById("bankForm").onsubmit = async (ev) => {
      ev.preventDefault();
      const fd = new FormData(ev.target);
      const bal = Number(fd.get("opening_balance") || 0);
      await addDoc(companySubCol(state.user.uid, state.activeCompany.id, "bank_accounts"), {
        bank_name: fd.get("bank_name"), account_number: fd.get("account_number"),
        ifsc: fd.get("ifsc"), account_type: fd.get("account_type"), opening_balance: bal, current_balance: bal
      });
      closeModal(); await loadCompanyData(); renderView(); toast("Bank account added");
    };
  };
}

function openInvoiceModal() {
  const customers = state.data.parties.filter((p) => p.type === "customer");
  const products = state.data.products;
  openModal("Create GST Sales Invoice", `
    <form id="invForm">
      <div class="form-grid">
        <div class="form-group"><label class="form-label">Invoice #</label><input class="form-control" name="invoice_number" value="INV-${Date.now().toString().slice(-5)}" required></div>
        <div class="form-group"><label class="form-label">Date</label><input type="date" class="form-control" name="date" value="${new Date().toISOString().slice(0,10)}" required></div>
      </div>
      <div class="form-group"><label class="form-label">Customer</label>
        <select class="form-control" name="party_id" required>
          ${customers.map((c) => `<option value="${e(c.id)}">${e(c.name)} (${e(c.state || "Maharashtra")})</option>`).join("")}
        </select>
      </div>
      <div class="form-grid">
        <div class="form-group"><label class="form-label">Product / Service</label>
          <select class="form-control" name="product_id" required>
            ${products.map((p) => `<option value="${e(p.id)}">${e(p.name)} — ${formatINR(p.selling_price, cur())}</option>`).join("")}
          </select>
        </div>
        <div class="form-group"><label class="form-label">Quantity</label><input type="number" min="1" class="form-control" name="qty" value="1" required></div>
      </div>
      <div class="form-group"><label class="form-label">Notes</label><input class="form-control" name="notes" placeholder="Thank you for your business"></div>
      <button class="btn btn-primary" type="submit">Generate GST Invoice</button>
    </form>`);
  document.getElementById("invForm").onsubmit = async (ev) => {
    ev.preventDefault();
    const fd = new FormData(ev.target);
    const party = customers.find((c) => c.id === fd.get("party_id"));
    const prod = products.find((p) => p.id === fd.get("product_id"));
    const qty = Number(fd.get("qty"));
    const subtotal = Number(prod.selling_price) * qty;
    const taxAmt = subtotal * (Number(prod.tax_rate || 18) / 100);
    const sameState = (party?.state || "").toLowerCase() === (state.activeCompany?.state || "").toLowerCase();
    const cgst = sameState ? taxAmt / 2 : 0;
    const sgst = sameState ? taxAmt / 2 : 0;
    const igst = sameState ? 0 : taxAmt;
    const total = subtotal + taxAmt;

    await addDoc(companySubCol(state.user.uid, state.activeCompany.id, "invoices"), {
      invoice_number: fd.get("invoice_number"), date: fd.get("date"), due_date: fd.get("date"),
      party_id: party.id, party_name: party.name, party_gstin: party.gstin || "",
      items: [{ name: prod.name, qty, rate: prod.selling_price, tax_rate: prod.tax_rate, amount: total }],
      subtotal, cgst, sgst, igst, total_amount: total, paid_amount: 0, status: "unpaid", notes: fd.get("notes")
    });
    await updateDoc(doc(db, "users", state.user.uid, "companies", state.activeCompany.id, "products", prod.id), {
      stock_qty: Math.max(0, Number(prod.stock_qty || 0) - qty)
    });
    closeModal(); await loadCompanyData(); renderView(); toast("GST Invoice created");
  };
}

function renderSales(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Sales Invoices</h3><button class="btn btn-primary btn-sm" id="addInvBtn">+ New Invoice</button></div>
      <table class="data-table">
        <thead><tr><th>Invoice #</th><th>Date</th><th>Customer</th><th>Taxable</th><th>GST</th><th>Total</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
          ${state.data.invoices.map((i) => `
            <tr>
              <td><strong>${e(i.invoice_number)}</strong></td>
              <td>${e(i.date)}</td>
              <td>${e(i.party_name)}</td>
              <td>${formatINR(i.subtotal, cur())}</td>
              <td>${formatINR(Number(i.cgst)+Number(i.sgst)+Number(i.igst), cur())}</td>
              <td><strong>${formatINR(i.total_amount, cur())}</strong></td>
              <td><span class="pill pill-${e(i.status)}">${e(i.status)}</span></td>
              <td>${i.status !== "paid" ? `<button class="btn btn-outline btn-sm mark-paid" data-col="invoices" data-id="${e(i.id)}" data-total="${i.total_amount}">Mark Paid</button>` : "—"}</td>
            </tr>`).join("")}
        </tbody>
      </table>
    </div>`;
  document.getElementById("addInvBtn").onclick = () => openInvoiceModal();
  document.querySelectorAll(".mark-paid").forEach((b) => {
    b.onclick = async () => {
      await updateDoc(doc(db, "users", state.user.uid, "companies", state.activeCompany.id, b.dataset.col, b.dataset.id), {
        status: "paid", paid_amount: Number(b.dataset.total)
      });
      await loadCompanyData(); renderView(); toast("Payment recorded");
    };
  });
}

function renderPurchases(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Purchase Bills</h3><button class="btn btn-primary btn-sm" id="addPurBtn">+ New Purchase Bill</button></div>
      <table class="data-table">
        <thead><tr><th>Bill #</th><th>Date</th><th>Supplier</th><th>Taxable</th><th>GST (ITC)</th><th>Total</th><th>Status</th></tr></thead>
        <tbody>
          ${state.data.purchases.map((p) => `
            <tr>
              <td><strong>${e(p.bill_number)}</strong></td>
              <td>${e(p.date)}</td>
              <td>${e(p.party_name)}</td>
              <td>${formatINR(p.subtotal, cur())}</td>
              <td>${formatINR(Number(p.cgst)+Number(p.sgst)+Number(p.igst), cur())}</td>
              <td><strong>${formatINR(p.total_amount, cur())}</strong></td>
              <td><span class="pill pill-${e(p.status)}">${e(p.status)}</span></td>
            </tr>`).join("")}
        </tbody>
      </table>
    </div>`;
  document.getElementById("addPurBtn").onclick = () => {
    const suppliers = state.data.parties.filter((p) => p.type === "supplier");
    const products = state.data.products;
    openModal("Record Purchase Bill", `
      <form id="purForm">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Bill #</label><input class="form-control" name="bill_number" value="PUR-${Date.now().toString().slice(-5)}" required></div>
          <div class="form-group"><label class="form-label">Date</label><input type="date" class="form-control" name="date" value="${new Date().toISOString().slice(0,10)}" required></div>
        </div>
        <div class="form-group"><label class="form-label">Supplier</label>
          <select class="form-control" name="party_id" required>${suppliers.map((s) => `<option value="${e(s.id)}">${e(s.name)}</option>`).join("")}</select>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Product</label>
            <select class="form-control" name="product_id" required>${products.map((p) => `<option value="${e(p.id)}">${e(p.name)} — ${formatINR(p.purchase_price, cur())}</option>`).join("")}</select>
          </div>
          <div class="form-group"><label class="form-label">Qty</label><input type="number" min="1" class="form-control" name="qty" value="1" required></div>
        </div>
        <button class="btn btn-primary" type="submit">Save Purchase Bill</button>
      </form>`);
    document.getElementById("purForm").onsubmit = async (ev) => {
      ev.preventDefault();
      const fd = new FormData(ev.target);
      const sup = suppliers.find((s) => s.id === fd.get("party_id"));
      const prod = products.find((p) => p.id === fd.get("product_id"));
      const qty = Number(fd.get("qty"));
      const subtotal = Number(prod.purchase_price) * qty;
      const tax = subtotal * (Number(prod.tax_rate || 18) / 100);
      const total = subtotal + tax;
      await addDoc(companySubCol(state.user.uid, state.activeCompany.id, "purchases"), {
        bill_number: fd.get("bill_number"), date: fd.get("date"), due_date: fd.get("date"),
        party_id: sup.id, party_name: sup.name, party_gstin: sup.gstin || "",
        items: [{ name: prod.name, qty, rate: prod.purchase_price, tax_rate: prod.tax_rate, amount: total }],
        subtotal, cgst: tax/2, sgst: tax/2, igst: 0, total_amount: total, paid_amount: 0, status: "unpaid"
      });
      await updateDoc(doc(db, "users", state.user.uid, "companies", state.activeCompany.id, "products", prod.id), {
        stock_qty: Number(prod.stock_qty || 0) + qty
      });
      closeModal(); await loadCompanyData(); renderView(); toast("Purchase bill saved");
    };
  };
}

function renderParties(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Parties (Customers &amp; Suppliers)</h3><button class="btn btn-primary btn-sm" id="addPartyBtn">+ Add Party</button></div>
      <table class="data-table">
        <thead><tr><th>Name</th><th>Type</th><th>GSTIN</th><th>State</th><th>Phone</th></tr></thead>
        <tbody>
          ${state.data.parties.map((p) => `<tr><td><strong>${e(p.name)}</strong></td><td>${e(p.type)}</td><td>${e(p.gstin || "-")}</td><td>${e(p.state || "-")}</td><td>${e(p.phone || "-")}</td></tr>`).join("")}
        </tbody>
      </table>
    </div>`;
  document.getElementById("addPartyBtn").onclick = () => {
    openModal("Add Customer / Supplier", `
      <form id="partyForm">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
          <div class="form-group"><label class="form-label">Type</label><select class="form-control" name="type"><option value="customer">Customer</option><option value="supplier">Supplier</option></select></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">GSTIN</label><input class="form-control" name="gstin"></div>
          <div class="form-group"><label class="form-label">State</label><input class="form-control" name="state" value="Maharashtra"></div>
        </div>
        <div class="form-group"><label class="form-label">Phone</label><input class="form-control" name="phone"></div>
        <button class="btn btn-primary" type="submit">Save Party</button>
      </form>`);
    document.getElementById("partyForm").onsubmit = async (ev) => {
      ev.preventDefault();
      const fd = new FormData(ev.target);
      await addDoc(companySubCol(state.user.uid, state.activeCompany.id, "parties"), {
        name: fd.get("name"), type: fd.get("type"), gstin: fd.get("gstin"),
        state: fd.get("state"), phone: fd.get("phone"), opening_balance: 0, current_balance: 0
      });
      closeModal(); await loadCompanyData(); renderView(); toast("Party added");
    };
  };
}

function renderInventory(el) {
  el.innerHTML = `
    <div class="panel">
      <div class="panel-header"><h3 style="margin:0;">Inventory &amp; Stock</h3><button class="btn btn-primary btn-sm" id="addProdBtn">+ Add Product</button></div>
      <table class="data-table">
        <thead><tr><th>Product</th><th>SKU</th><th>HSN/SAC</th><th>Purchase</th><th>Selling</th><th>GST %</th><th>Stock</th></tr></thead>
        <tbody>
          ${state.data.products.map((p) => `<tr><td><strong>${e(p.name)}</strong></td><td>${e(p.sku)}</td><td>${e(p.hsn_sac)}</td><td>${formatINR(p.purchase_price, cur())}</td><td>${formatINR(p.selling_price, cur())}</td><td>${p.tax_rate}%</td><td><strong>${p.stock_qty} ${e(p.unit)}</strong></td></tr>`).join("")}
        </tbody>
      </table>
    </div>`;
  document.getElementById("addProdBtn").onclick = () => {
    openModal("Add Inventory Item", `
      <form id="prodForm">
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Name</label><input class="form-control" name="name" required></div>
          <div class="form-group"><label class="form-label">SKU</label><input class="form-control" name="sku" required></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">HSN/SAC</label><input class="form-control" name="hsn_sac" value="998314"></div>
          <div class="form-group"><label class="form-label">GST %</label><input type="number" class="form-control" name="tax_rate" value="18"></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">Purchase Price</label><input type="number" class="form-control" name="purchase_price" required></div>
          <div class="form-group"><label class="form-label">Selling Price</label><input type="number" class="form-control" name="selling_price" required></div>
        </div>
        <div class="form-group"><label class="form-label">Opening Stock Qty</label><input type="number" class="form-control" name="stock_qty" value="10"></div>
        <button class="btn btn-primary" type="submit">Save Product</button>
      </form>`);
    document.getElementById("prodForm").onsubmit = async (ev) => {
      ev.preventDefault();
      const fd = new FormData(ev.target);
      await addDoc(companySubCol(state.user.uid, state.activeCompany.id, "products"), {
        name: fd.get("name"), sku: fd.get("sku"), hsn_sac: fd.get("hsn_sac"),
        category: "General", unit: "Nos", purchase_price: Number(fd.get("purchase_price")),
        selling_price: Number(fd.get("selling_price")), tax_rate: Number(fd.get("tax_rate")),
        stock_qty: Number(fd.get("stock_qty")), reorder_level: 5
      });
      closeModal(); await loadCompanyData(); renderView(); toast("Product added");
    };
  };
}

function renderGST(el) {
  const outTax = state.data.invoices.reduce((s, i) => s + Number(i.cgst || 0) + Number(i.sgst || 0) + Number(i.igst || 0), 0);
  const inITC = state.data.purchases.reduce((s, p) => s + Number(p.cgst || 0) + Number(p.sgst || 0) + Number(p.igst || 0), 0);
  const netPayable = Math.max(0, outTax - inITC);
  el.innerHTML = `
    <div class="kpi-grid">
      <div class="kpi-card"><div class="kpi-label">GSTR-1 Outward Tax</div><div class="kpi-value">${formatINR(outTax, cur())}</div></div>
      <div class="kpi-card"><div class="kpi-label">GSTR-2 Input Tax Credit (ITC)</div><div class="kpi-value" style="color:#10B981;">${formatINR(inITC, cur())}</div></div>
      <div class="kpi-card"><div class="kpi-label">GSTR-3B Net Tax Payable</div><div class="kpi-value" style="color:#2563EB;">${formatINR(netPayable, cur())}</div></div>
    </div>
    <div class="panel">
      <h3 style="margin-top:0;">GSTR-1 Outward Supplies Summary</h3>
      <table class="data-table">
        <thead><tr><th>Invoice #</th><th>Customer GSTIN</th><th>Taxable Value</th><th>CGST</th><th>SGST</th><th>IGST</th></tr></thead>
        <tbody>
          ${state.data.invoices.map((i) => `<tr><td>${e(i.invoice_number)}</td><td>${e(i.party_gstin || "B2C")}</td><td>${formatINR(i.subtotal, cur())}</td><td>${formatINR(i.cgst, cur())}</td><td>${formatINR(i.sgst, cur())}</td><td>${formatINR(i.igst, cur())}</td></tr>`).join("")}
        </tbody>
      </table>
    </div>`;
}

function renderReports(el) {
  const sales = state.data.invoices.reduce((s, i) => s + Number(i.subtotal || 0), 0);
  const purchases = state.data.purchases.reduce((s, p) => s + Number(p.subtotal || 0), 0);
  const indirectExp = state.data.ledgers.filter((l) => l.group_type === "Expenses" && l.name !== "Purchase Account").reduce((s, l) => s + Number(l.current_balance || 0), 0);
  const netProfit = sales - purchases - indirectExp;
  const cashBank = state.data.bank_accounts.reduce((s, b) => s + Number(b.current_balance || 0), 0);
  const receivables = state.data.invoices.reduce((s, i) => s + (Number(i.total_amount) - Number(i.paid_amount || 0)), 0);
  const payables = state.data.purchases.reduce((s, p) => s + (Number(p.total_amount) - Number(p.paid_amount || 0)), 0);

  el.innerHTML = `
    <div class="form-grid">
      <div class="panel">
        <h3 style="margin-top:0;">Profit &amp; Loss Statement</h3>
        <table class="data-table">
          <tr><td>Sales Revenue (Excl. GST)</td><td style="text-align:right;"><strong>${formatINR(sales, cur())}</strong></td></tr>
          <tr><td>Less: Cost of Purchases</td><td style="text-align:right;">${formatINR(purchases, cur())}</td></tr>
          <tr><td>Less: Indirect Expenses</td><td style="text-align:right;">${formatINR(indirectExp, cur())}</td></tr>
          <tr><td><strong>Net Profit</strong></td><td style="text-align:right;"><strong style="color:#10B981;">${formatINR(netProfit, cur())}</strong></td></tr>
        </table>
      </div>
      <div class="panel">
        <h3 style="margin-top:0;">Balance Sheet Snapshot</h3>
        <table class="data-table">
          <tr><td>Bank &amp; Cash Balances</td><td style="text-align:right;">${formatINR(cashBank, cur())}</td></tr>
          <tr><td>Accounts Receivable</td><td style="text-align:right;">${formatINR(receivables, cur())}</td></tr>
          <tr><td>Accounts Payable</td><td style="text-align:right;">${formatINR(payables, cur())}</td></tr>
          <tr><td><strong>Net Working Liquid Position</strong></td><td style="text-align:right;"><strong style="color:#2563EB;">${formatINR(cashBank + receivables - payables, cur())}</strong></td></tr>
        </table>
      </div>
    </div>`;
}

function renderSettings(el) {
  const c = state.activeCompany || {};
  el.innerHTML = `
    <div class="panel" style="max-width:640px;">
      <h3 style="margin-top:0;">Company Profile &amp; Firestore Seed</h3>
      <form id="settingsForm">
        <div class="form-group"><label class="form-label">Company Name</label><input class="form-control" name="name" value="${e(c.name || "")}" required></div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">GSTIN</label><input class="form-control" name="gstin" value="${e(c.gstin || "")}"></div>
          <div class="form-group"><label class="form-label">PAN</label><input class="form-control" name="pan" value="${e(c.pan || "")}"></div>
        </div>
        <div class="form-grid">
          <div class="form-group"><label class="form-label">State</label><input class="form-control" name="state" value="${e(c.state || "")}"></div>
          <div class="form-group"><label class="form-label">Currency Symbol</label><input class="form-control" name="currency_symbol" value="${e(c.currency_symbol || "₹")}"></div>
        </div>
        <div class="form-group"><label class="form-label">Address</label><input class="form-control" name="address" value="${e(c.address || "")}"></div>
        <div style="display:flex; gap:10px;">
          <button class="btn btn-primary" type="submit">Save Settings</button>
          <button class="btn btn-outline" type="button" id="reseedBtn">Seed New Demo Company</button>
        </div>
      </form>
    </div>`;
  document.getElementById("settingsForm").onsubmit = async (ev) => {
    ev.preventDefault();
    const fd = new FormData(ev.target);
    await updateDoc(doc(db, "users", state.user.uid, "companies", state.activeCompany.id), {
      name: fd.get("name"), gstin: fd.get("gstin"), pan: fd.get("pan"),
      state: fd.get("state"), currency_symbol: fd.get("currency_symbol"), address: fd.get("address")
    });
    await loadCompaniesAndActive();
    toast("Settings updated");
  };
  document.getElementById("reseedBtn").onclick = async () => {
    await seedDemoCompany(state.user.uid);
    state.profile = await getUserProfile(state.user.uid);
    await loadCompaniesAndActive();
    await loadCompanyData();
    renderView();
    toast("Demo company seeded in Firestore");
  };
}

onAuthStateChanged(auth, async (user) => {
  if (!user) {
    window.location.href = "/login.html";
    return;
  }
  state.user = user;
  document.getElementById("userName").textContent = user.displayName || user.email.split("@")[0];
  document.getElementById("userEmail").textContent = user.email;
  document.getElementById("userAvatar").textContent = (user.displayName || user.email || "U")[0].toUpperCase();

  await ensureUserAndSeedDemo(user);
  state.profile = await getUserProfile(user.uid);
  await loadCompaniesAndActive();
  await loadCompanyData();
  renderView();
});
