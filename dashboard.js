/**
 * CLOUD-TALLY: Smart Accounting. Simple Business.
 * Dashboard Core Scripts, Dynamic Invoicing & Chart.js Integration
 */

document.addEventListener('DOMContentLoaded', function () {
    // -------------------------------------------------------------
    // 1. Mobile Dashboard Sidebar Toggle
    // -------------------------------------------------------------
    const sidebar = document.querySelector('.dashboard-sidebar');
    const toggleBtn = document.querySelector('.topbar-toggle');

    if (toggleBtn && sidebar) {
        let backdrop = document.querySelector('.sidebar-backdrop');
        if (!backdrop) {
            backdrop = document.createElement('div');
            backdrop.className = 'sidebar-backdrop';
            backdrop.style.cssText = 'position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(16,76,56,0.5);backdrop-filter:blur(2px);z-index:1040;display:none;';
            document.body.appendChild(backdrop);
        }

        toggleBtn.addEventListener('click', function () {
            sidebar.classList.toggle('show');
            backdrop.style.display = sidebar.classList.contains('show') ? 'block' : 'none';
        });

        backdrop.addEventListener('click', function () {
            sidebar.classList.remove('show');
            backdrop.style.display = 'none';
        });
    }

    // -------------------------------------------------------------
    // 2. Real-Time Dynamic Invoicing System (Line Items & Totals)
    // -------------------------------------------------------------
    const invoiceItemsBody = document.getElementById('invoiceItemsBody');
    const addInvoiceItemBtn = document.getElementById('addInvoiceItemBtn');

    function calculateInvoiceTotals() {
        if (!invoiceItemsBody) return;

        let subtotal = 0;
        let totalTax = 0;

        const rows = invoiceItemsBody.querySelectorAll('.invoice-item-row');
        rows.forEach(row => {
            const qtyInput = row.querySelector('.item-qty');
            const priceInput = row.querySelector('.item-price');
            const taxSelect = row.querySelector('.item-tax');
            const totalDisplay = row.querySelector('.item-total');

            const qty = parseFloat(qtyInput ? qtyInput.value : 1) || 0;
            const price = parseFloat(priceInput ? priceInput.value : 0) || 0;
            const taxRate = parseFloat(taxSelect ? taxSelect.value : 0) || 0;

            const lineSubtotal = qty * price;
            const lineTax = (lineSubtotal * taxRate) / 100;
            const lineTotal = lineSubtotal + lineTax;

            if (totalDisplay) {
                totalDisplay.value = lineTotal.toFixed(2);
            }

            subtotal += lineSubtotal;
            totalTax += lineTax;
        });

        const discountInput = document.getElementById('inv_discount');
        const discount = parseFloat(discountInput ? discountInput.value : 0) || 0;
        const grandTotal = Math.max(0, (subtotal + totalTax) - discount);

        const subtotalEl = document.getElementById('inv_subtotal_display');
        const taxEl = document.getElementById('inv_tax_display');
        const grandTotalEl = document.getElementById('inv_total_display');

        const subtotalInput = document.getElementById('inv_subtotal_input');
        const taxInput = document.getElementById('inv_tax_input');
        const grandTotalInput = document.getElementById('inv_total_input');

        if (subtotalEl) subtotalEl.textContent = subtotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (taxEl) taxEl.textContent = totalTax.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        if (grandTotalEl) grandTotalEl.textContent = grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        if (subtotalInput) subtotalInput.value = subtotal.toFixed(2);
        if (taxInput) taxInput.value = totalTax.toFixed(2);
        if (grandTotalInput) grandTotalInput.value = grandTotal.toFixed(2);
    }

    if (invoiceItemsBody) {
        // Delegate change/input events for dynamic rows
        invoiceItemsBody.addEventListener('input', function (e) {
            if (e.target.matches('.item-qty, .item-price, .item-tax')) {
                calculateInvoiceTotals();
            }
        });
        invoiceItemsBody.addEventListener('change', function (e) {
            if (e.target.matches('.item-qty, .item-price, .item-tax')) {
                calculateInvoiceTotals();
            }
        });

        // Remove row delegation
        invoiceItemsBody.addEventListener('click', function (e) {
            const removeBtn = e.target.closest('.btn-remove-item');
            if (removeBtn) {
                const rows = invoiceItemsBody.querySelectorAll('.invoice-item-row');
                if (rows.length > 1) {
                    removeBtn.closest('.invoice-item-row').remove();
                    calculateInvoiceTotals();
                } else {
                    alert('An invoice must contain at least one item line.');
                }
            }
        });

        const discountInput = document.getElementById('inv_discount');
        if (discountInput) {
            discountInput.addEventListener('input', calculateInvoiceTotals);
        }

        // Add Row Button
        if (addInvoiceItemBtn) {
            addInvoiceItemBtn.addEventListener('click', function () {
                const newRow = document.createElement('tr');
                newRow.className = 'invoice-item-row';
                newRow.innerHTML = `
                    <td>
                        <input type="text" name="items[desc][]" class="form-control" placeholder="Product or service description" required>
                    </td>
                    <td style="width: 100px;">
                        <input type="number" name="items[qty][]" class="form-control item-qty" value="1" min="0.1" step="any" required>
                    </td>
                    <td style="width: 150px;">
                        <input type="number" name="items[price][]" class="form-control item-price" value="0.00" min="0" step="any" required>
                    </td>
                    <td style="width: 130px;">
                        <select name="items[tax][]" class="form-select item-tax">
                            <option value="0">0% GST</option>
                            <option value="5">5% GST</option>
                            <option value="12">12% GST</option>
                            <option value="18" selected>18% GST</option>
                            <option value="28">28% GST</option>
                        </select>
                    </td>
                    <td style="width: 140px;">
                        <input type="text" class="form-control item-total" value="0.00" readonly style="background:#F7F9F8; font-weight:700;">
                    </td>
                    <td style="width: 50px; text-align: center;">
                        <button type="button" class="btn btn-outline-danger btn-sm btn-remove-item" title="Remove line item">
                            <i class="fa-solid fa-trash-can"></i>
                        </button>
                    </td>
                `;
                invoiceItemsBody.appendChild(newRow);
                calculateInvoiceTotals();
            });
        }

        // Initial calculation on page load
        calculateInvoiceTotals();
    }

    // -------------------------------------------------------------
    // 3. Single-Item Accounting Forms (Add Income / Add Expense)
    // -------------------------------------------------------------
    const calcAmount = document.getElementById('calc_amount');
    const calcTaxRate = document.getElementById('calc_tax_rate');
    const calcTaxAmount = document.getElementById('calc_tax_amount');
    const calcTotalAmount = document.getElementById('calc_total_amount');

    function calculateSingleItem() {
        if (!calcAmount || !calcTaxRate || !calcTaxAmount || !calcTotalAmount) return;
        const base = parseFloat(calcAmount.value) || 0;
        const rate = parseFloat(calcTaxRate.value) || 0;
        const tax = (base * rate) / 100;
        const total = base + tax;

        calcTaxAmount.value = tax.toFixed(2);
        calcTotalAmount.value = total.toFixed(2);
    }

    if (calcAmount && calcTaxRate) {
        calcAmount.addEventListener('input', calculateSingleItem);
        calcTaxRate.addEventListener('change', calculateSingleItem);
        calculateSingleItem();
    }

    // -------------------------------------------------------------
    // 4. Client-side Table Search Filter
    // -------------------------------------------------------------
    const searchInputs = document.querySelectorAll('.table-search-input');
    searchInputs.forEach(input => {
        const targetTableId = input.getAttribute('data-table');
        const targetTable = document.getElementById(targetTableId);
        if (!targetTable) return;

        input.addEventListener('keyup', function () {
            const query = this.value.toLowerCase();
            const rows = targetTable.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    });

    // -------------------------------------------------------------
    // 5. Chart.js Visualizations (Cash Flow & Expense Donut)
    // -------------------------------------------------------------
    const cashFlowCanvas = document.getElementById('cashFlowChart');
    if (cashFlowCanvas && typeof Chart !== 'undefined') {
        const labels = JSON.parse(cashFlowCanvas.getAttribute('data-labels') || '[]');
        const income = JSON.parse(cashFlowCanvas.getAttribute('data-income') || '[]');
        const expenses = JSON.parse(cashFlowCanvas.getAttribute('data-expenses') || '[]');

        new Chart(cashFlowCanvas, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Income',
                        data: income,
                        backgroundColor: '#16845B',
                        borderRadius: 6,
                        barPercentage: 0.6,
                        categoryPercentage: 0.7
                    },
                    {
                        label: 'Expenses',
                        data: expenses,
                        backgroundColor: '#EF4444',
                        borderRadius: 6,
                        barPercentage: 0.6,
                        categoryPercentage: 0.7
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: { family: 'Plus Jakarta Sans', weight: '600' }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ctx.dataset.label + ': ₹ ' + ctx.raw.toLocaleString('en-IN');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Plus Jakarta Sans' } }
                    },
                    y: {
                        grid: { color: '#E5ECE8' },
                        ticks: {
                            font: { family: 'Plus Jakarta Sans' },
                            callback: function (val) {
                                return '₹ ' + (val >= 1000 ? (val / 1000) + 'k' : val);
                            }
                        }
                    }
                }
            }
        });
    }

    const expenseDonutCanvas = document.getElementById('expenseDonutChart');
    if (expenseDonutCanvas && typeof Chart !== 'undefined') {
        const labels = JSON.parse(expenseDonutCanvas.getAttribute('data-labels') || '[]');
        const data = JSON.parse(expenseDonutCanvas.getAttribute('data-values') || '[]');
        const colors = JSON.parse(expenseDonutCanvas.getAttribute('data-colors') || '[]');

        new Chart(expenseDonutCanvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors.length > 0 ? colors : ['#16845B', '#22A373', '#104C38', '#F59E0B', '#EF4444', '#64748B'],
                    borderWidth: 2,
                    borderColor: '#FFFFFF'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            font: { family: 'Plus Jakarta Sans', size: 12, weight: '500' }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                return ' ' + ctx.label + ': ₹ ' + ctx.raw.toLocaleString('en-IN');
                            }
                        }
                    }
                }
            }
        });
    }
});

// Helper for print
function printDocument() {
    window.print();
}
