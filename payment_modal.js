/**
 * Cloud Tally - Simulated Payment Gateway Interactivity (Razorpay/Stripe UI)
 */

function openPaymentModal(planId, planName, planPrice, billingCycle) {
    const modal = document.getElementById('paymentModal');
    if (!modal) return;

    // Populate modal fields
    document.getElementById('modal_plan_id').value = planId;
    document.getElementById('modal_plan_name').textContent = planName;
    document.getElementById('modal_plan_price').textContent = '₹ ' + parseFloat(planPrice).toLocaleString();
    document.getElementById('modal_billing_cycle').textContent = billingCycle === 'yearly' ? 'Annual Billing (1 Year)' : 'Monthly Billing (30 Days)';
    document.getElementById('modal_amount_input').value = planPrice;

    // Reset view
    document.getElementById('paymentProcessingState').style.display = 'none';
    document.getElementById('paymentMethodContainer').style.display = 'block';
    document.getElementById('paySubmitBtn').disabled = false;
    document.getElementById('paySubmitBtn').innerHTML = '<i class="fa-solid fa-shield-halved"></i> Complete Simulated Payment';

    modal.classList.add('active');
}

function closePaymentModal() {
    const modal = document.getElementById('paymentModal');
    if (modal) {
        modal.classList.remove('active');
    }
}

document.addEventListener('DOMContentLoaded', function () {
    // Payment Method Tab Switching
    const methodTabs = document.querySelectorAll('.pay-method-tab');
    const methodContents = document.querySelectorAll('.pay-tab-content');
    const methodInput = document.getElementById('selected_payment_method');

    methodTabs.forEach(tab => {
        tab.addEventListener('click', function () {
            methodTabs.forEach(t => t.classList.remove('active'));
            methodContents.forEach(c => c.style.display = 'none');

            this.classList.add('active');
            const target = this.getAttribute('data-target');
            const targetEl = document.getElementById(target);
            if (targetEl) targetEl.style.display = 'block';

            if (methodInput) {
                methodInput.value = this.getAttribute('data-method');
            }
        });
    });

    // Form Submission with Gateway Simulation
    const paymentForm = document.getElementById('simulatedPaymentForm');
    if (paymentForm) {
        paymentForm.addEventListener('submit', function (e) {
            e.preventDefault();

            const submitBtn = document.getElementById('paySubmitBtn');
            const methodContainer = document.getElementById('paymentMethodContainer');
            const processingState = document.getElementById('paymentProcessingState');

            // Hide method selection, show simulated processing animation
            methodContainer.style.display = 'none';
            processingState.style.display = 'block';
            submitBtn.disabled = true;

            // Generate Simulated Transaction ID
            const txnId = 'TXN_CT_' + Math.floor(1000000000 + Math.random() * 9000000000);
            document.getElementById('generated_txn_id').value = txnId;

            // Simulate banking authorization delay (1.5 seconds)
            setTimeout(() => {
                paymentForm.submit();
            }, 1500);
        });
    }
});
