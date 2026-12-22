// CLOUD-TALLY: Practice Workshop Seed Content (4 Guided TallyPrime Workshops)

export const WORKSHOPS_SEED = [
  {
    id: "ws-company-setup",
    order: 1,
    tag: "Workshop 1 • Company Setup",
    title: "Create a Company and Set Features",
    description: "Start from zero: create a practice company, enter state and financial year, and enable GST & Inventory features (F11).",
    difficulty: "Beginner",
    estimatedMinutes: 15,
    totalSteps: 6,
    steps: [
      {
        id: "s1",
        title: "Create Your Practice Company",
        instruction: "Right side ke Gateway of Tally mein 'Create Company' open karo aur ek nayi practice company banao.",
        why: "Tally mein har accounting entry kisi company ke andar save hoti hai. Bina company banaye ledgers ya vouchers nahi ban sakte.",
        example: "Company Name: Shree Ganesh Traders | State: Maharashtra | Mailing Name: Shree Ganesh Traders",
        hint: "Gateway of Tally → Masters → Create → Company par click karo. Company Name zaroor bharo aur 'Save Company' dabao.",
        targetView: "create-company",
        checkType: "company_exists"
      },
      {
        id: "s2",
        title: "Set Financial Year Beginning",
        instruction: "Apni company ka Financial Year Start Date set karo (India mein FY 1 April se shuru hota hai).",
        why: "Financial Year decide karta hai ki Trial Balance, P&L aur Balance Sheet kis 12-month period ke liye banegi.",
        example: "Financial Year Beginning: 2026-04-01 (1 April 2026)",
        hint: "Create Company ya Alter Company form mein Financial Year Date '2026-04-01' (ya koi bhi April 1) set karke Save karo.",
        targetView: "create-company",
        checkType: "company_fy_set"
      },
      {
        id: "s3",
        title: "Set Company State & Base Currency",
        instruction: "Company ka State aur Currency Symbol (₹ / INR) sahi se set karo.",
        why: "GST calculation ke liye company ka State bahut important hai — same state mein CGST+SGST aur alag state mein IGST lagta hai.",
        example: "State: Maharashtra (or Karnataka / Delhi) | Currency Symbol: ₹",
        hint: "Company form mein State select karo aur Currency Symbol '₹' rakh kar Save Company click karo.",
        targetView: "create-company",
        checkType: "company_state_currency"
      },
      {
        id: "s4",
        title: "Enable GST Feature (F11)",
        instruction: "Gateway of Tally mein 'Features (F11)' kholo aur 'Enable Goods and Services Tax (GST)' ON karo.",
        why: "GST feature ON karne ke baad hi Sales/Purchase vouchers mein CGST, SGST aur IGST auto-calculate hote hain.",
        example: "Enable GST: Checked (ON)",
        hint: "Gateway of Tally → Alter → Features (F11) click karo, GST checkbox tick karo aur 'Save Features' dabao.",
        targetView: "features",
        checkType: "feature_gst_on"
      },
      {
        id: "s5",
        title: "Enter Valid 15-Character GSTIN",
        instruction: "Features (F11) screen par apni company ka sample 15-character GSTIN enter karo aur save karo.",
        why: "Valid GSTIN ke bina B2B invoices aur GSTR-1/3B reports complete nahi maani jaati. Practice ke liye sample format use karo.",
        example: "Sample GSTIN: 27AABCS1429B1Z5 (2 digit state code + 10 char PAN + 1 + Z + check char)",
        hint: "GSTIN field mein exactly 15 characters (letters + numbers) daalo, jaise '27AABCS1429B1Z5', aur 'Save Features' click karo.",
        targetView: "features",
        checkType: "feature_gstin_valid"
      },
      {
        id: "s6",
        title: "Enable Inventory & Bill-wise Details",
        instruction: "Features (F11) mein 'Maintain Accounts with Inventory' aur 'Enable Bill-wise Entry' dono ON karke save karo.",
        why: "Inventory se stock quantities track hoti hain aur Bill-wise entry se customer/supplier ke pending bills manage hote hain.",
        example: "Maintain Inventory: ON | Bill-wise Details: ON",
        hint: "Features (F11) screen par dono checkboxes tick karo aur 'Save Features' button click karo.",
        targetView: "features",
        checkType: "feature_inventory_billwise"
      }
    ]
  },
  {
    id: "ws-ledgers-groups",
    order: 2,
    tag: "Workshop 2 • Masters",
    title: "Create Ledgers and Groups",
    description: "Learn Tally's chart of accounts by creating custom Groups and Ledgers for Sales, Purchases, Parties, Expenses, and Capital.",
    difficulty: "Beginner",
    estimatedMinutes: 20,
    totalSteps: 6,
    steps: [
      {
        id: "s1",
        title: "Create a Custom Group",
        instruction: "Gateway of Tally → Create → Group mein jakar ek custom group 'Mumbai Customers' banao under 'Sundry Debtors'.",
        why: "Groups ledgers ko organize karte hain. Region-wise ya category-wise groups se Outstanding reports fast mil jaati hain.",
        example: "Group Name: Mumbai Customers | Under: Sundry Debtors",
        hint: "Create → Group open karo, Name mein 'Mumbai Customers' likho, Under dropdown mein 'Sundry Debtors' chuno aur Save karo.",
        targetView: "create-group",
        checkType: "group_exists",
        expected: { nameContains: "mumbai", parentGroup: "Sundry Debtors" }
      },
      {
        id: "s2",
        title: "Create Capital Account Ledger",
        instruction: "Ek 'Owner Capital' (ya 'Capital Account') ledger banao under group 'Capital Account' with Opening Balance ₹ 5,00,000 (Cr).",
        why: "Business start karne mein owner jo paisa lagata hai, woh Capital Account mein Credit (Cr) balance ke roop mein record hota hai.",
        example: "Name: Capital Account | Under: Capital Account | Opening Balance: 500000 | Cr",
        hint: "Create → Ledger kholo. Name 'Capital Account', Under 'Capital Account', Opening Balance 500000, Type 'Cr' select karke Save karo.",
        targetView: "create-ledger",
        checkType: "ledger_match",
        expected: { nameIncludes: "capital", group: "Capital Account", balanceType: "Cr", minOpening: 1 }
      },
      {
        id: "s3",
        title: "Create Sales Account Ledger",
        instruction: "Ek 'Sales Account' ledger banao under 'Sales Accounts'.",
        why: "Saare Sales vouchers mein goods ya services bechne ki value Sales Account mein credit hoti hai.",
        example: "Name: Local Sales Account (ya Sales Account) | Under: Sales Accounts | Opening Balance: 0 | Cr",
        hint: "Create → Ledger mein Name mein 'Sales' word zaroor ho aur Under group 'Sales Accounts' select karo.",
        targetView: "create-ledger",
        checkType: "ledger_match",
        expected: { nameIncludes: "sales", group: "Sales Accounts" }
      },
      {
        id: "s4",
        title: "Create Purchase Account Ledger",
        instruction: "Ek 'Purchase Account' ledger banao under 'Purchase Accounts'.",
        why: "Supplier se khareede gaye goods ki cost Purchase Account mein debit hoti hai, jo Gross Profit nikalne ke kaam aati hai.",
        example: "Name: Purchase Account | Under: Purchase Accounts | Opening Balance: 0 | Dr",
        hint: "Create → Ledger mein Name mein 'Purchase' likho aur Under group 'Purchase Accounts' select karke Save karo.",
        targetView: "create-ledger",
        checkType: "ledger_match",
        expected: { nameIncludes: "purchase", group: "Purchase Accounts" }
      },
      {
        id: "s5",
        title: "Create a Customer Ledger (Sundry Debtor)",
        instruction: "Ek customer ledger banao (e.g. 'Reliance Traders') under 'Sundry Debtors' with State filled.",
        why: "Credit par becha gaya maal customer ke Sundry Debtors ledger mein track hota hai, aur State se GST type decide hota hai.",
        example: "Name: Reliance Traders | Under: Sundry Debtors | State: Maharashtra",
        hint: "Create → Ledger open karo, customer ka naam likho, Under 'Sundry Debtors' chuno, State select karo aur Save karo.",
        targetView: "create-ledger",
        checkType: "ledger_match",
        expected: { group: "Sundry Debtors", requireState: true }
      },
      {
        id: "s6",
        title: "Create an Expense Ledger (Indirect Expenses)",
        instruction: "Ek 'Office Rent' ledger banao under 'Indirect Expenses'.",
        why: "Rent, salary, electricity jaise running expenses Indirect Expenses mein aate hain aur Net Profit ko affect karte hain.",
        example: "Name: Office Rent | Under: Indirect Expenses | Opening Balance: 0 | Dr",
        hint: "Create → Ledger mein Name 'Office Rent' (ya koi bhi rent/expense) aur Under 'Indirect Expenses' chuno aur Save karo.",
        targetView: "create-ledger",
        checkType: "ledger_match",
        expected: { group: "Indirect Expenses" }
      }
    ]
  },
  {
    id: "ws-gst-vouchers",
    order: 3,
    tag: "Workshop 3 • GST Vouchers",
    title: "Sales and Purchase Voucher Entry with GST",
    description: "Practice recording real GST Sales (F8), Purchase (F9), Receipt (F6), Payment (F5) and Journal (F7) vouchers in your sandbox.",
    difficulty: "Intermediate",
    estimatedMinutes: 25,
    totalSteps: 6,
    steps: [
      {
        id: "s1",
        title: "Record an Intra-State GST Sales Voucher (F8)",
        instruction: "Vouchers → Sales (F8) mein ek intra-state (same state) GST sale entry karo — jaise company aur customer dono same state ke hon.",
        why: "Same state (intra-state) sale par tax 50%-50% split hota hai: CGST + SGST. Isse local GST filing accurate rehti hai.",
        example: "Type: Sales | Party State: Same as Company | Taxable Amount: 50000 | GST Rate: 18% → CGST 4500 + SGST 4500 = 59000",
        hint: "Vouchers → Sales (F8) chuno, Party State ko Company State ke barabar rakho, Amount > 0 aur GST Rate 5/12/18/28% chuno, phir Save Voucher dabao.",
        targetView: "vouchers",
        presetVoucherType: "Sales",
        checkType: "voucher_sales_intrastate"
      },
      {
        id: "s2",
        title: "Record an Inter-State GST Sales Voucher (F8)",
        instruction: "Ab ek inter-state (different state) Sales Voucher enter karo jisme IGST apply ho.",
        why: "Jab buyer kisi alag state mein hota hai, CGST+SGST ke bajay single IGST lagta hai.",
        example: "Type: Sales | Party State: Karnataka (agar company Maharashtra hai) | Amount: 40000 | GST: 18% → IGST 7200",
        hint: "Vouchers → Sales (F8) mein Party State ko apni company ke State se alag select karo, aur GST > 0% rakh kar Save Voucher karo.",
        targetView: "vouchers",
        presetVoucherType: "Sales",
        checkType: "voucher_sales_interstate"
      },
      {
        id: "s3",
        title: "Record a GST Purchase Voucher (F9)",
        instruction: "Vouchers → Purchase (F9) mein ek supplier bill record karo with GST (Input Tax Credit).",
        why: "Registered supplier se kiye gaye GST purchase par aapko Input Tax Credit (ITC) milta hai jo Output Tax se adjust hota hai.",
        example: "Type: Purchase | Amount: 30000 | GST Rate: 18% | Total: 35400",
        hint: "Vouchers → Purchase (F9) select karo, valid supplier/party naam daalo, Amount > 0 aur GST > 0% select karke Save karo.",
        targetView: "vouchers",
        presetVoucherType: "Purchase",
        checkType: "voucher_purchase_gst"
      },
      {
        id: "s4",
        title: "Record Customer Payment Receipt (F6)",
        instruction: "Vouchers → Receipt (F6) mein customer se mile payment ki entry karo.",
        why: "Receipt voucher se customer ka pending balance kam hota hai aur Bank/Cash balance badhta hai.",
        example: "Type: Receipt | Party: Reliance Traders | Amount: 59000 | Narration: Received against Sales bill",
        hint: "Vouchers → Receipt (F6) chuno, Amount > 0 daalo, Narration likho aur 'Save Voucher' dabao.",
        targetView: "vouchers",
        presetVoucherType: "Receipt",
        checkType: "voucher_type_exists",
        expected: { voucherType: "Receipt" }
      },
      {
        id: "s5",
        title: "Record Supplier / Expense Payment (F5)",
        instruction: "Vouchers → Payment (F5) mein ek payment entry karo (supplier ya office rent).",
        why: "Payment voucher saare cash/bank outflows track karta hai taaki aapka Bank Reconciliation match rahe.",
        example: "Type: Payment | Party: Office Rent | Amount: 15000 | Narration: Monthly office rent paid",
        hint: "Vouchers → Payment (F5) select karo, Party aur Amount > 0 bharo aur Save Voucher click karo.",
        targetView: "vouchers",
        presetVoucherType: "Payment",
        checkType: "voucher_type_exists",
        expected: { voucherType: "Payment" }
      },
      {
        id: "s6",
        title: "Record a Journal Entry (F7)",
        instruction: "Vouchers → Journal (F7) mein ek adjustment entry record karo with a clear narration.",
        why: "Journal voucher non-cash adjustments jaise depreciation, accrued expense ya rectification entries ke liye use hota hai.",
        example: "Type: Journal | Party/Account: Depreciation A/c | Amount: 5000 | Narration: Monthly depreciation adjustment",
        hint: "Vouchers → Journal (F7) chuno, Amount > 0 aur Narration bhar kar 'Save Voucher' click karo.",
        targetView: "vouchers",
        presetVoucherType: "Journal",
        checkType: "voucher_type_exists",
        expected: { voucherType: "Journal", requireNarration: true }
      }
    ]
  },
  {
    id: "ws-financial-reports",
    order: 4,
    tag: "Workshop 4 • Reports",
    title: "View Trial Balance, P&L and Balance Sheet",
    description: "Read and verify live financial reports generated from your practice sandbox — Trial Balance, Profit & Loss, and Balance Sheet.",
    difficulty: "Intermediate",
    estimatedMinutes: 15,
    totalSteps: 5,
    steps: [
      {
        id: "s1",
        title: "Open and Inspect the Trial Balance",
        instruction: "Gateway of Tally → Reports → Trial Balance open karo aur Debit / Credit totals verify karo.",
        why: "Trial Balance double-entry accounting ka accuracy check hai — agar entries sahi hain to Total Debit aur Total Credit hamesha barabar hote hain.",
        example: "Reports tab → Trial Balance button click karo.",
        hint: "Right panel ke Gateway of Tally mein 'Reports' click karo, phir 'Trial Balance' tab select karo.",
        targetView: "reports",
        presetReport: "trial-balance",
        checkType: "report_viewed",
        expected: { report: "trial-balance" }
      },
      {
        id: "s2",
        title: "Open Profit & Loss A/c",
        instruction: "Reports section mein 'Profit & Loss A/c' open karo aur Gross/Net Profit dekho.",
        why: "Profit & Loss account batata hai ki business ne total income mein se expenses ghata kar profit kamaya ya loss hua.",
        example: "Sales Revenue − (Purchases + Indirect Expenses) = Net Profit / Loss",
        hint: "Reports mein 'Profit & Loss' tab par click karo.",
        targetView: "reports",
        presetReport: "pnl",
        checkType: "report_viewed",
        expected: { report: "pnl" }
      },
      {
        id: "s3",
        title: "Open the Balance Sheet",
        instruction: "Reports section mein 'Balance Sheet' open karo aur Assets vs Liabilities position check karo.",
        why: "Balance Sheet ek snapshot hai jo dikhata hai ki company ke paas kitne Assets hain aur kitni Liabilities + Capital hai.",
        example: "Assets (Cash, Bank, Debtors) vs Liabilities (Capital, Creditors, GST Payable)",
        hint: "Reports mein 'Balance Sheet' tab par click karo.",
        targetView: "reports",
        presetReport: "balance-sheet",
        checkType: "report_viewed",
        expected: { report: "balance-sheet" }
      },
      {
        id: "s4",
        title: "Add a Rent/Expense Payment & Refresh Reports",
        instruction: "Vouchers → Payment (F5) mein ek nayi expense payment entry karo (amount ≥ ₹100) taaki live P&L update dekh sako.",
        why: "Tally ka sabse bada fayda real-time reporting hai — jaise hi aap voucher save karte hain, P&L aur Balance Sheet instantly update hoti hain.",
        example: "Type: Payment | Party: Electricity Expense | Amount: 2500",
        hint: "Gateway of Tally → Vouchers → Payment (F5) open karke ₹100 ya usse zyada ki Payment entry save karo.",
        targetView: "vouchers",
        presetVoucherType: "Payment",
        checkType: "voucher_type_exists",
        expected: { voucherType: "Payment" }
      },
      {
        id: "s5",
        title: "Re-Verify Updated Profit & Loss",
        instruction: "Wapas Reports → Profit & Loss open karo aur confirm karo ki expense updated dikh raha hai.",
        why: "Audit aur practice dono mein har entry ke baad reports re-check karna best habit hai.",
        example: "Reports → Profit & Loss → Check updated Net Profit figure.",
        hint: "Reports tab par click karke 'Profit & Loss' kholo, phir 'Check My Work' click karo.",
        targetView: "reports",
        presetReport: "pnl",
        checkType: "all_reports_plus_payment"
      }
    ]
  }
];
