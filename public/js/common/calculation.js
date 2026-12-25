window.JU = window.JU || {};

window.JU.calc = (function () {
    function num(val, fallback) {
        const parsed = parseFloat(val);
        return Number.isFinite(parsed) && parsed >= 0 ? parsed : (fallback || 0);
    }

    function computeOrderItem(params) {
        const qty = Math.max(1, parseInt(params.qty || '1', 10) || 1);
        const purity = Math.min(100, num(params.purity, 0));
        const rate = num(params.rate, 0);
        const gross = num(params.gross, 0);
        const less = Math.min(gross, num(params.less, 0));
        const net = Math.max(0, gross - less);
        const wastagePct = Math.min(100, num(params.wastagePct, 0));
        const wastageGm = net * (wastagePct / 100);
        const fine = (net * (purity / 100)) + wastageGm;
        const makingCharge = num(params.makingCharge, 0);
        const makingUnit = params.makingUnit || 'per_gram';
        const labour = num(params.labour, 0);

        let makingTotal = makingCharge;
        if (makingUnit === 'per_gram') makingTotal = makingCharge * net;
        else if (makingUnit === 'per_piece') makingTotal = makingCharge * qty;

        const metalValue = rate > 0 ? (net * rate) : 0;
        const total = metalValue + makingTotal + labour;

        return {
            qty: qty,
            gross: gross,
            less: less,
            net: net,
            wastageGm: wastageGm,
            fine: fine,
            makingTotal: makingTotal,
            labour: labour,
            total: total,
        };
    }

    function computeMetalAdvance(grossVal, netVal, tunchVal, rateVal) {
        const gross = num(grossVal, 0);
        const net = num(netVal, 0) > 0 ? num(netVal, 0) : gross;
        const tunch = Math.min(100, num(tunchVal, 0));
        const fine = net * (tunch / 100);
        const rate = num(rateVal, 0);
        return {
            net: net,
            fine: fine,
            amount: fine * rate,
        };
    }

    return {
        num: num,
        computeOrderItem: computeOrderItem,
        computeMetalAdvance: computeMetalAdvance,
    };
})();
