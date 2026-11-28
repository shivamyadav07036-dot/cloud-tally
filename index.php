<?php
/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Public Commercial SaaS Landing Page
 */
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/functions.php';

$page_title = 'Cloud-Tally – Smart Accounting. Simple Business.';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="hero-content">
            <div class="hero-pill">
                <i class="fa-solid fa-cloud"></i>
                <span>Enterprise Cloud Accounting Platform</span>
            </div>
            
            <h1 class="hero-title">
                Manage Your Business Finances Smarter with <span class="text-gradient">Cloud-Tally</span>
            </h1>
            
            <p class="hero-desc">
                The all-in-one cloud accounting SaaS engineered for modern businesses. From double-entry ledger bookkeeping, GST sales invoicing, and purchase bills to real-time inventory and automated Balance Sheet &amp; P&amp;L reporting.
            </p>
            
            <div class="hero-cta">
                <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-primary btn-lg">
                    <i class="fa-solid fa-rocket"></i> Get Started Free
                </a>
                <a href="<?= BASE_URL ?>auth/login.php" class="btn btn-outline btn-lg">
                    <i class="fa-solid fa-right-to-bracket"></i> Live Demo Portal
                </a>
                <a href="<?= BASE_URL ?>database/install.php" class="btn btn-outline-primary btn-lg">
                    <i class="fa-solid fa-database"></i> 1-Click Installer
                </a>
            </div>
            
            <div class="hero-trust">
                <span><i class="fa-solid fa-circle-check"></i> GST Compliant</span>
                <span><i class="fa-solid fa-circle-check"></i> Multi-Company Ready</span>
                <span><i class="fa-solid fa-circle-check"></i> Double-Entry Precision</span>
                <span><i class="fa-solid fa-circle-check"></i> Instant Financial Reports</span>
            </div>
        </div>

        <!-- Dashboard Mockup Preview -->
        <div class="hero-preview">
            <div class="preview-wrapper">
                <div class="preview-browser-bar">
                    <div class="browser-dots">
                        <span class="browser-dot red"></span>
                        <span class="browser-dot yellow"></span>
                        <span class="browser-dot green"></span>
                    </div>
                    <div class="browser-url">
                        <i class="fa-solid fa-lock" style="color: #10B981; font-size: 11px;"></i>
                        <span>https://app.cloudtally.com/dashboard/apex-infotech</span>
                    </div>
                    <span class="badge bg-primary" style="font-size: 11px; padding: 4px 8px;">Live Preview</span>
                </div>
                
                <div class="preview-body">
                    <!-- KPI Cards Preview -->
                    <div class="mock-metrics">
                        <div class="mock-card">
                            <div class="card-label">Total Revenue</div>
                            <div class="card-value">₹ 2,92,640.00</div>
                            <div class="card-trend up"><i class="fa-solid fa-arrow-up"></i> +18.4% this month</div>
                        </div>
                        <div class="mock-card">
                            <div class="card-label">Purchase Expenses</div>
                            <div class="card-value">₹ 1,59,300.00</div>
                            <div class="card-trend"><i class="fa-solid fa-receipt"></i> 100% Tax Deductible</div>
                        </div>
                        <div class="mock-card">
                            <div class="card-label">Net Operating Profit</div>
                            <div class="card-value" style="color: #10B981;">₹ 91,340.00</div>
                            <div class="card-trend up"><i class="fa-solid fa-chart-line"></i> 31.2% Margin</div>
                        </div>
                        <div class="mock-card">
                            <div class="card-label">Bank &amp; Cash Balance</div>
                            <div class="card-value" style="color: #2563EB;">₹ 5,11,330.00</div>
                            <div class="card-trend"><i class="fa-solid fa-building-columns"></i> Reconciled</div>
                        </div>
                    </div>

                    <!-- Charts & Recent Activity Preview -->
                    <div class="mock-charts-row">
                        <div class="mock-chart-card">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <strong style="font-size: 14px; color: #0F172A;"><i class="fa-solid fa-chart-simple text-primary me-2"></i> Cash Flow: Sales vs Purchases</strong>
                                <span class="badge bg-light text-secondary border">Last 6 Months</span>
                            </div>
                            <div style="height: 140px; display: flex; align-items: flex-end; gap: 20px; padding: 10px 0;">
                                <div style="flex:1; text-align:center;">
                                    <div style="background:#2563EB; height:75px; border-radius:4px 4px 0 0; margin-bottom:4px;"></div>
                                    <span style="font-size:11px; color:#64748B;">Oct</span>
                                </div>
                                <div style="flex:1; text-align:center;">
                                    <div style="background:#2563EB; height:90px; border-radius:4px 4px 0 0; margin-bottom:4px;"></div>
                                    <span style="font-size:11px; color:#64748B;">Nov</span>
                                </div>
                                <div style="flex:1; text-align:center;">
                                    <div style="background:#2563EB; height:110px; border-radius:4px 4px 0 0; margin-bottom:4px;"></div>
                                    <span style="font-size:11px; color:#64748B;">Dec</span>
                                </div>
                                <div style="flex:1; text-align:center;">
                                    <div style="background:#2563EB; height:130px; border-radius:4px 4px 0 0; margin-bottom:4px;"></div>
                                    <span style="font-size:11px; color:#64748B;">Jan</span>
                                </div>
                                <div style="flex:1; text-align:center;">
                                    <div style="background:#2563EB; height:140px; border-radius:4px 4px 0 0; margin-bottom:4px;"></div>
                                    <span style="font-size:11px; color:#64748B;">Feb</span>
                                </div>
                            </div>
                        </div>

                        <div class="mock-chart-card">
                            <strong style="font-size: 14px; color: #0F172A; display:block; margin-bottom: 12px;"><i class="fa-solid fa-clock-rotate-left text-info me-2"></i> Recent Invoices</strong>
                            <div style="font-size: 12px; line-height: 1.8;">
                                <div class="d-flex justify-content-between border-bottom py-1">
                                    <span>INV-2026-001</span>
                                    <span class="badge bg-success">₹ 1,00,300</span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom py-1">
                                    <span>INV-2026-002</span>
                                    <span class="badge bg-success">₹ 1,39,240</span>
                                </div>
                                <div class="d-flex justify-content-between py-1">
                                    <span>INV-2026-003</span>
                                    <span class="badge bg-danger">₹ 53,100 Due</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="section section-light" id="features">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">Enterprise Accounting Engine</span>
            <h2 class="section-title">Built for Modern Businesses, Accountants &amp; Enterprises</h2>
            <p class="section-subtitle">Everything required to maintain audit-grade books, track inventory, file taxes, and stay on top of your cash flow.</p>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-book-journal-whills"></i></div>
                <h3>Double-Entry General Ledger</h3>
                <p>Complete chart of accounts with standard accounting groups, ledgers, and multi-line balanced journal entries.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                <h3>GST Invoicing &amp; Billing</h3>
                <p>Generate professional, tax-compliant sales invoices with live CGST, SGST, IGST calculations and printable PDFs.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-cart-shopping"></i></div>
                <h3>Purchases &amp; Vendor Management</h3>
                <p>Record supplier purchase bills, claim Input Tax Credit (ITC), and manage accounts payable with payment logging.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                <h3>Real-Time Stock &amp; Inventory</h3>
                <p>Track product quantities automatically on every sale or purchase with min-stock alert warnings and stock valuation.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-building-columns"></i></div>
                <h3>Banking &amp; Cash Management</h3>
                <p>Monitor multi-bank accounts and petty cash, record contra fund transfers, and reconcile bank balances seamlessly.</p>
            </div>

            <div class="feature-card">
                <div class="feature-icon"><i class="fa-solid fa-chart-pie"></i></div>
                <h3>Financial Statements</h3>
                <p>Instant automated Balance Sheets, Trading &amp; Profit &amp; Loss statements, Cash Flow, and Trial Balance reports.</p>
            </div>
        </div>
    </div>
</section>

<!-- Benefits Section -->
<section class="section section-white" id="about">
    <div class="container">
        <div class="benefits-wrapper">
            <div>
                <span class="section-tag">Why Choose Cloud-Tally</span>
                <h2 class="section-title">Say Goodbye to Complex Desktop Accounting</h2>
                <p class="section-subtitle">Cloud-Tally combines the robust reliability of traditional desktop accounting software with the flexibility, collaboration, and modern elegance of cloud SaaS.</p>
                
                <div class="benefits-list">
                    <div class="benefit-item">
                        <div class="benefit-check"><i class="fa-solid fa-check"></i></div>
                        <div>
                            <h4>Multi-Company Architecture</h4>
                            <p>Manage separate companies and distinct financial years under a single user account with instant switching.</p>
                        </div>
                    </div>

                    <div class="benefit-item">
                        <div class="benefit-check"><i class="fa-solid fa-check"></i></div>
                        <div>
                            <h4>Automated GST Returns Preparation</h4>
                            <p>Instant summaries for GSTR-1 outward supplies, GSTR-2 inward purchases, and GSTR-3B net tax computation.</p>
                        </div>
                    </div>

                    <div class="benefit-item">
                        <div class="benefit-check"><i class="fa-solid fa-check"></i></div>
                        <div>
                            <h4>Role-Based Access Control</h4>
                            <p>Grant tailored permissions to administrators, accountants, and staff members to protect sensitive business data.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="benefit-visual-card">
                <h3>Designed for Commercial Precision</h3>
                <p>Experience lightning-fast accounting with zero latency, prepared PDO queries, and bank-grade data security.</p>
                
                <div class="stat-pills">
                    <div class="stat-pill">
                        <div class="num">100%</div>
                        <div class="lbl">Mathematical Balance</div>
                    </div>
                    <div class="stat-pill">
                        <div class="num">&lt; 0.1s</div>
                        <div class="lbl">Report Computation</div>
                    </div>
                    <div class="stat-pill">
                        <div class="num">GST Ready</div>
                        <div class="lbl">HSN/SAC Compliant</div>
                    </div>
                    <div class="stat-pill">
                        <div class="num">24/7</div>
                        <div class="lbl">Secure Cloud Access</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How It Works Section -->
<section class="section section-light" id="how-it-works">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">Workflow</span>
            <h2 class="section-title">Start Managing Accounts in 3 Simple Steps</h2>
            <p class="section-subtitle">Get your business financials running in minutes with Cloud-Tally.</p>
        </div>

        <div class="steps-grid">
            <div class="step-card">
                <div class="step-num">1</div>
                <h3>Create Company Profile</h3>
                <p>Register your company name, GSTIN, bank details, and financial year start date to auto-configure standard chart of accounts.</p>
            </div>

            <div class="step-card">
                <div class="step-num">2</div>
                <h3>Issue Invoices &amp; Bills</h3>
                <p>Add customers, suppliers, and inventory items. Generate GST invoices, log purchase bills, and record receipts.</p>
            </div>

            <div class="step-card">
                <div class="step-num">3</div>
                <h3>View Real-Time Statements</h3>
                <p>Watch your Profit &amp; Loss statement, Balance Sheet, and GST summaries calculate automatically in real time.</p>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Accordion -->
<section class="section section-white" id="faq">
    <div class="container">
        <div class="section-header">
            <span class="section-tag">Common Inquiries</span>
            <h2 class="section-title">Frequently Asked Questions</h2>
            <p class="section-subtitle">Answers to common questions regarding Cloud-Tally accounting features and setup.</p>
        </div>

        <div class="faq-list">
            <div class="faq-item active">
                <div class="faq-question">
                    <span>Is Cloud-Tally compliant with GST regulations?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Yes! Cloud-Tally supports intra-state (CGST + SGST) and inter-state (IGST) tax calculations, HSN/SAC codes, and generates return-ready summaries for GSTR-1, GSTR-2, and GSTR-3B.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>Can I manage multiple companies or branches?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Absolutely. Cloud-Tally features a native company switcher in the top navigation bar, allowing you to manage books, ledgers, invoices, and bank accounts for several business entities under one roof.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>How does double-entry accounting work in Cloud-Tally?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Every transaction (Sales, Purchases, Payments, and Manual Journal Vouchers) automatically balances corresponding Debit and Credit ledgers. Your Trial Balance and Balance Sheet remain perfectly in sync at all times.
                </div>
            </div>

            <div class="faq-item">
                <div class="faq-question">
                    <span>How do I run Cloud-Tally locally in XAMPP?</span>
                    <i class="fa-solid fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    Simply place this folder inside your XAMPP <code>htdocs/</code> directory, start Apache and MySQL, and navigate to <code>http://localhost/cloud-tally/database/install.php</code> to run the 1-click database installer with pre-seeded demo records.
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Contact & Call to Action -->
<section class="container" id="contact">
    <div class="cta-section">
        <h2>Experience Smart Accounting Today</h2>
        <p>Join thousands of enterprises and small businesses managing their daily finances with Cloud-Tally.</p>
        <div class="d-flex justify-content-center gap-3 flex-wrap">
            <a href="<?= BASE_URL ?>auth/register.php" class="btn btn-dark btn-lg">
                <i class="fa-solid fa-user-plus"></i> Create Free Account
            </a>
            <a href="<?= BASE_URL ?>auth/login.php" class="btn btn-outline btn-lg" style="background:white; color:var(--primary); font-weight:700;">
                <i class="fa-solid fa-right-to-bracket"></i> Sign In to Demo
            </a>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
