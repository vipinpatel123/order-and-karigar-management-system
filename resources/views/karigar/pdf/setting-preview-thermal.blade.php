<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $docTitle }} (80mm)</title>
    <style>
        @page { margin: 8px; }
        body { font-family: DejaVu Sans Mono, monospace; font-size: 9px; color: #000; margin: 0; }
        .center { text-align: center; }
        .sep { border-top: 1px dashed #000; margin: 5px 0; }
        .row { width: 100%; border-collapse: collapse; }
        .row td { padding: 2px 0; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="center">
        @if (! empty($fields['shop_name']))
            <strong style="font-size:11px;">{{ $setting->shop_name ?: 'JUST UDHARI JEWELLERS' }}</strong><br>
        @endif
        @if (! empty($fields['shop_address']))
            <span>{{ $setting->shop_address }}</span><br>
            <span>Ph: {{ $setting->shop_phone }}</span><br>
        @endif
        <strong>{{ strtoupper($docTitle) }}</strong>
    </div>
    <div class="sep"></div>
    @if (! empty($fields['job_no_date']))
        <div>No: KW-0001 &nbsp; Date: {{ date('d M Y') }}</div>
    @endif
    @if (! empty($fields['karigar_name_mobile']))
        <div>Karigar: Sample Karigar (9876543210)</div>
    @endif
    <div class="sep"></div>
    @if (! empty($fields['item_details']))
        <table class="row">
            <tr><td>1. Gold Ring (22K)</td><td class="right">9.166 g CD</td></tr>
            <tr><td colspan="2">PCS: 2 | Gr: 10.000 | Net: 9.500 | Fine: 9.120</td></tr>
        </table>
    @endif
    <div class="sep"></div>
    @if (! empty($fields['advance_amount']))
        <div>Advance: &#8377;5,000.00</div>
    @endif
    @if (! empty($fields['terms_conditions']) && $setting->terms_work_issue)
        <div style="font-size:8px;margin-top:4px;">{{ $setting->terms_work_issue }}</div>
    @endif
    <div class="sep"></div>
    @if (! empty($fields['signature']))
        <div style="margin-top:16px;">Sign: ____________________</div>
    @endif
</body>
</html>
