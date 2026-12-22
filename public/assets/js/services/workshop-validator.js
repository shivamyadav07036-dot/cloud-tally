// CLOUD-TALLY: Step Validator for Practice Workshops (Hinglish-friendly feedback)

function norm(val) {
  return String(val ?? "").trim().toLowerCase();
}

export function validateWorkshopStep(step, sandbox) {
  const company = sandbox?.company || null;
  const features = sandbox?.features || {};
  const groups = Array.isArray(sandbox?.groups) ? sandbox.groups : [];
  const ledgers = Array.isArray(sandbox?.ledgers) ? sandbox.ledgers : [];
  const vouchers = Array.isArray(sandbox?.vouchers) ? sandbox.vouchers : [];
  const reportsViewed = Array.isArray(sandbox?.reportsViewed) ? sandbox.reportsViewed : [];
  const exp = step.expected || {};

  switch (step.checkType) {
    case "company_exists": {
      if (company && norm(company.name).length >= 2) {
        return {
          ok: true,
          message: `Bahut badhiya! Company "${company.name}" successfully create ho gayi hai.`
        };
      }
      return {
        ok: false,
        message: "Abhi koi company create nahi hui hai. Right side mein Gateway of Tally → Create Company open karo, Company Name bharo aur 'Save Company' click karo."
      };
    }

    case "company_fy_set": {
      if (!company) {
        return {
          ok: false,
          message: "Pehle apni practice company banao (Create Company), tab Financial Year date set karo."
        };
      }
      const fy = String(company.fyStart || "").trim();
      if (/^\d{4}-\d{2}-\d{2}$/.test(fy)) {
        return {
          ok: true,
          message: `Perfect! Financial Year beginning date ${fy} save ho gayi hai.`
        };
      }
      return {
        ok: false,
        message: "Financial Year Start Date missing hai. Create/Alter Company mein jakar date select karo (e.g. 2026-04-01) aur 'Save Company' dabao."
      };
    }

    case "company_state_currency": {
      if (!company) {
        return {
          ok: false,
          message: "Pehle company create karo, phir State aur Currency set karo."
        };
      }
      if (norm(company.state).length >= 2 && String(company.currency || "").trim().length >= 1) {
        return {
          ok: true,
          message: `Shabash! State "${company.state}" aur Currency "${company.currency}" sahi se set ho gaye.`
        };
      }
      return {
        ok: false,
        message: "State ya Currency Symbol blank hai. Company form mein State select karo aur Currency Symbol '₹' rakh kar save karo."
      };
    }

    case "feature_gst_on": {
      if (features.gstEnabled === true) {
        return {
          ok: true,
          message: "Sahi hai! GST feature (F11) ON ho gaya hai. Ab aap tax vouchers bana sakte ho."
        };
      }
      return {
        ok: false,
        message: "GST feature abhi OFF hai. Right panel mein 'Features (F11)' open karo, 'Enable GST' checkbox tick karo aur 'Save Features' dabao."
      };
    }

    case "feature_gstin_valid": {
      const gstin = String(features.gstin || "").trim().toUpperCase();
      if (!features.gstEnabled) {
        return {
          ok: false,
          message: "Pehle 'Enable GST' ON karo, phir 15-character GSTIN enter karke Save Features dabao."
        };
      }
      if (/^[0-9A-Z]{15}$/.test(gstin)) {
        return {
          ok: true,
          message: `Great! Sample GSTIN "${gstin}" (15 characters) successfully save ho gaya hai.`
        };
      }
      return {
        ok: false,
        message: `GSTIN valid nahi hai (${gstin.length} chars mile). Exactly 15 letters/numbers daalo — jaise 27AABCS1429B1Z5 — aur Save Features click karo.`
      };
    }

    case "feature_inventory_billwise": {
      if (features.inventoryEnabled && features.billWiseEnabled) {
        return {
          ok: true,
          message: "Awesome! Inventory aur Bill-wise Details dono ON ho gaye. Aapki company Tally practice ke liye ready hai!"
        };
      }
      const missing = [];
      if (!features.inventoryEnabled) missing.push("Maintain Accounts with Inventory");
      if (!features.billWiseEnabled) missing.push("Enable Bill-wise Entry");
      return {
        ok: false,
        message: `Abhi ye features OFF hain: ${missing.join(" aur ")}. Features (F11) mein jakar tick karo aur 'Save Features' click karo.`
      };
    }

    case "group_exists": {
      const match = groups.find((g) => {
        const nameOk = !exp.nameContains || norm(g.name).includes(norm(exp.nameContains));
        const parentOk = !exp.parentGroup || norm(g.under) === norm(exp.parentGroup);
        return nameOk && parentOk;
      });
      if (match) {
        return {
          ok: true,
          message: `Bilkul sahi! Group "${match.name}" successfully "${match.under}" ke under ban gaya.`
        };
      }
      return {
        ok: false,
        message: `Abhi sahi group nahi mila. Create → Group kholo, naam mein "${exp.nameContains || "Mumbai"}" likho (e.g. Mumbai Customers), Under "${exp.parentGroup || "Sundry Debtors"}" select karo aur Save dabao.`
      };
    }

    case "ledger_match": {
      const match = ledgers.find((l) => {
        const nameOk = !exp.nameIncludes || norm(l.name).includes(norm(exp.nameIncludes));
        const grpOk = !exp.group || norm(l.under) === norm(exp.group);
        const balTypeOk = !exp.balanceType || norm(l.balanceType) === norm(exp.balanceType);
        const minOk = !exp.minOpening || Number(l.openingBalance || 0) >= Number(exp.minOpening);
        const stateOk = !exp.requireState || norm(l.state).length >= 2;
        return nameOk && grpOk && balTypeOk && minOk && stateOk;
      });
      if (match) {
        return {
          ok: true,
          message: `Perfect! Ledger "${match.name}" (${match.under}) sahi tarike se ban gaya hai.`
        };
      }
      const tips = [];
      if (exp.nameIncludes) tips.push(`Name mein "${exp.nameIncludes}" ho`);
      if (exp.group) tips.push(`Under group "${exp.group}" ho`);
      if (exp.minOpening) tips.push(`Opening Balance > 0 ho`);
      if (exp.balanceType) tips.push(`Balance Type "${exp.balanceType}" ho`);
      if (exp.requireState) tips.push(`State selected ho`);
      return {
        ok: false,
        message: `Required ledger abhi nahi mila. Check karo: ${tips.join(", ")}. Create → Ledger mein details bhar kar 'Save Ledger' dabao.`
      };
    }

    case "voucher_sales_intrastate": {
      const companyState = norm(company?.state || "Maharashtra");
      const match = vouchers.find((v) => {
        if (norm(v.type) !== "sales") return false;
        const amtOk = Number(v.taxableAmount || v.amount || 0) > 0;
        const gstOk = Number(v.gstRate || 0) > 0;
        const vState = norm(v.partyState || "");
        const refState = v.companyState ? norm(v.companyState) : companyState;
        return amtOk && gstOk && vState !== "" && vState === refState;
      });
      if (match) {
        return {
          ok: true,
          message: `Shabash! Intra-state Sales voucher (${match.partyName}) mein CGST ₹${match.cgst} + SGST ₹${match.sgst} sahi apply hua hai.`
        };
      }
      return {
        ok: false,
        message: `Intra-state Sales (F8) entry nahi mili. Party State ko company ke State (${company?.state || "Maharashtra"}) ke SAME rakho, Amount > 0 aur GST Rate (> 0%) select karke Save Voucher dabao.`
      };
    }

    case "voucher_sales_interstate": {
      const companyState = norm(company?.state || "Maharashtra");
      const match = vouchers.find((v) => {
        if (norm(v.type) !== "sales") return false;
        const amtOk = Number(v.taxableAmount || v.amount || 0) > 0;
        const gstOk = Number(v.gstRate || 0) > 0;
        const vState = norm(v.partyState || "");
        const refState = v.companyState ? norm(v.companyState) : companyState;
        return amtOk && gstOk && vState !== "" && vState !== refState;
      });
      if (match) {
        return {
          ok: true,
          message: `Bahut achha! Inter-state Sales voucher (${match.partyName}) mein IGST ₹${match.igst} sahi calculate hua hai.`
        };
      }
      return {
        ok: false,
        message: `Inter-state Sales (F8) voucher nahi mila. Party State ko company State (${company?.state || "Maharashtra"}) se ALAG state select karo (jaise Karnataka ya Delhi), GST > 0% rakho aur Save Voucher dabao.`
      };
    }

    case "voucher_purchase_gst": {
      const match = vouchers.find((v) =>
        norm(v.type) === "purchase" &&
        Number(v.taxableAmount || v.amount || 0) > 0 &&
        Number(v.gstRate || 0) > 0
      );
      if (match) {
        return {
          ok: true,
          message: `Great job! Purchase voucher (${match.partyName}) with ${match.gstRate}% GST record ho gaya hai (ITC eligible!).`
        };
      }
      return {
        ok: false,
        message: "GST wala Purchase (F9) voucher abhi nahi mila. Vouchers → Purchase (F9) select karo, Amount > 0 aur GST Rate > 0% select karke Save Voucher dabao."
      };
    }

    case "voucher_type_exists": {
      const targetType = norm(exp.voucherType);
      const match = vouchers.find((v) => {
        if (norm(v.type) !== targetType) return false;
        if (Number(v.taxableAmount || v.amount || 0) <= 0) return false;
        if (exp.requireNarration && norm(v.narration).length < 3) return false;
        return true;
      });
      if (match) {
        return {
          ok: true,
          message: `Sahi hai! ${exp.voucherType} voucher successfully save ho gaya hai (₹ ${Number(match.totalAmount || match.amount || 0).toLocaleString("en-IN")}).`
        };
      }
      const extra = exp.requireNarration ? " aur Narration zaroor likho" : "";
      return {
        ok: false,
        message: `${exp.voucherType} voucher abhi record nahi hua. Vouchers → ${exp.voucherType} select karo, Amount > 0 daalo${extra} aur 'Save Voucher' dabao.`
      };
    }

    case "report_viewed": {
      const rep = norm(exp.report);
      if (reportsViewed.map(norm).includes(rep)) {
        return {
          ok: true,
          message: `Badhiya! Aapne "${exp.report}" report successfully inspect kar li hai.`
        };
      }
      const label =
        rep === "trial-balance" ? "Trial Balance" :
        rep === "pnl" ? "Profit & Loss" :
        rep === "balance-sheet" ? "Balance Sheet" : exp.report;
      return {
        ok: false,
        message: `Abhi aapne "${label}" report open nahi ki hai. Right panel mein Gateway of Tally → Reports click karo aur "${label}" tab kholo.`
      };
    }

    case "all_reports_plus_payment": {
      const viewedSet = new Set(reportsViewed.map(norm));
      const hasReports = viewedSet.has("trial-balance") && viewedSet.has("pnl") && viewedSet.has("balance-sheet");
      const hasPayment = vouchers.some((v) => norm(v.type) === "payment" && Number(v.amount || 0) >= 100);
      if (hasReports && hasPayment) {
        return {
          ok: true,
          message: "Superb! Aapne teeno main reports aur live Payment update verify kar liya hai. Workshop complete!"
        };
      }
      const missing = [];
      if (!viewedSet.has("trial-balance")) missing.push("Trial Balance");
      if (!viewedSet.has("pnl")) missing.push("Profit & Loss");
      if (!viewedSet.has("balance-sheet")) missing.push("Balance Sheet");
      if (!hasPayment) missing.push("ek Payment (F5) entry ≥ ₹100");
      return {
        ok: false,
        message: `Thoda sa baaki hai: ${missing.join(", ")} complete karke dobara 'Check My Work' click karo.`
      };
    }

    default:
      return { ok: true, message: "Step verified!" };
  }
}
