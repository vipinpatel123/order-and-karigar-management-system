<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $docTitle }} Preview</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f1f29; margin: 20px; position: relative; }
        .watermark { position: fixed; top: 35%; left: 28%; width: 44%; text-align: center; opacity: {{ ($setting->watermark_opacity ?? 6) / 100 }}; z-index: -1; }
        .header { border-bottom: 2px solid #FF7900; padding-bottom: 8px; margin-bottom: 12px; }
        .shop-name { font-size: 17px; font-weight: bold; color: #FF7900; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ddd; padding: 6px; text-align: left; }
        th { background: #FFF4EB; }
        .text-right { text-align: right; }
        .box { border: 1px solid #e5e7eb; padding: 8px; margin-top: 10px; }
        .sign-table td { border: none; padding-top: 28px; width: 50%; }
    </style>
</head>
<body>
    @if ($setting->watermark_path && file_exists(storage_path('app/public/' . $setting->watermark_path)))
        <div class="watermark">
            <img src="{{ storage_path('app/public/' . $setting->watermark_path) }}" style="max-width: 240px;" alt="">
        </div>
    @endif

    <div class="header">
        <table style="border:none;margin:0;">
            <tr>
                <td style="border:none;padding:0;width:65%;">
                    @if (! empty($fields['shop_logo']) && $setting->logo_path && file_exists(storage_path('app/public/' . $setting->logo_path)))
                        <img src="{{ storage_path('app/public/' . $setting->logo_path) }}" style="max-height:42px;margin-bottom:4px;" alt=""><br>
                    @endif
                    @if (! empty($fields['shop_name']))
                        <div class="shop-name">{{ $setting->shop_name ?: 'JUST UDHARI JEWELLERS' }}</div>
                    @endif
                    @if ($setting->shop_tagline)
                        <div style="font-size:10px;color:#666;">{{ $setting->shop_tagline }}</div>
                    @endif
                    @if (! empty($fields['shop_address']))
                        <div>{{ $setting->shop_address }} @if($setting->shop_phone) &middot; Ph: {{ $setting->shop_phone }} @endif</div>
                    @endif
                </td>
                <td style="border:none;padding:0;text-align:right;vertical-align:top;">
                    <strong style="font-size:14px;">{{ strtoupper($docTitle) }}</strong><br>
                    @if (! empty($fields['job_no_date']))
                        <span>Doc No: <strong>KW-0001</strong></span><br>
                        <span>Date: {{ date('d M Y') }}</span>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    @if (! empty($fields['karigar_name_mobile']))
        <div class="box">
            <strong>Karigar:</strong> Sample Karigar (9876543210)
        </div>
    @endif

    @if (! empty($fields['item_details']))
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    @if (! empty($fields['pcs'])) <th class="text-right">PCS</th> @endif
                    @if (! empty($fields['gross_wt'])) <th class="text-right">Gross</th> @endif
                    @if (! empty($fields['less_wt'])) <th class="text-right">Less</th> @endif
                    @if (! empty($fields['stone_wt'])) <th class="text-right">Stone</th> @endif
                    @if (! empty($fields['net_wt'])) <th class="text-right">Net</th> @endif
                    @if (! empty($fields['tunch'])) <th class="text-right">Tunch</th> @endif
                    @if (! empty($fields['wastage'])) <th class="text-right">Wastage</th> @endif
                    @if (! empty($fields['fine_wt'])) <th class="text-right">Fine</th> @endif
                    @if (! empty($fields['cd_purity'])) <th class="text-right">CD Pur</th> @endif
                    @if (! empty($fields['cd_wt'])) <th class="text-right">CD Wt</th> @endif
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Gold Ring (22K)</td>
                    @if (! empty($fields['pcs'])) <td class="text-right">2</td> @endif
                    @if (! empty($fields['gross_wt'])) <td class="text-right">10.000</td> @endif
                    @if (! empty($fields['less_wt'])) <td class="text-right">0.200</td> @endif
                    @if (! empty($fields['stone_wt'])) <td class="text-right">0.300</td> @endif
                    @if (! empty($fields['net_wt'])) <td class="text-right">9.500</td> @endif
                    @if (! empty($fields['tunch'])) <td class="text-right">92.00%</td> @endif
                    @if (! empty($fields['wastage'])) <td class="text-right">4.00%</td> @endif
                    @if (! empty($fields['fine_wt'])) <td class="text-right">9.120</td> @endif
                    @if (! empty($fields['cd_purity'])) <td class="text-right">99.50%</td> @endif
                    @if (! empty($fields['cd_wt'])) <td class="text-right">9.166</td> @endif
                </tr>
            </tbody>
        </table>
    @endif

    @if (! empty($fields['gold_settlement_balance']) || ! empty($fields['advance_amount']))
        <div class="box">
            @if (! empty($fields['gold_settlement_balance'])) <strong>Gold Settlement Balance:</strong> 9.166 g CD &nbsp;|&nbsp; @endif
            @if (! empty($fields['advance_amount'])) <strong>Advance Amount:</strong> &#8377;5,000.00 @endif
        </div>
    @endif

    @if (! empty($fields['remarks']))
        <div class="box"><strong>Remarks:</strong> Sample manufacturing instructions.</div>
    @endif

    @if (! empty($fields['terms_conditions']) && $setting->terms_work_issue)
        <div class="box" style="font-size:9px;color:#555;">
            <strong>Terms &amp; Conditions:</strong><br>
            {!! nl2br(e($setting->terms_work_issue)) !!}
        </div>
    @endif

    @if (! empty($fields['signature']))
        <table class="sign-table">
            <tr>
                <td>______________________<br>Karigar Signature</td>
                <td class="text-right">
                    @if ($setting->signature_path && file_exists(storage_path('app/public/' . $setting->signature_path)))
                        <img src="{{ storage_path('app/public/' . $setting->signature_path) }}" style="max-height:32px;" alt=""><br>
                    @endif
                    @if ($setting->seal_path && file_exists(storage_path('app/public/' . $setting->seal_path)))
                        <img src="{{ storage_path('app/public/' . $setting->seal_path) }}" style="max-height:36px;" alt=""><br>
                    @endif
                    ______________________<br>Authorised Signature
                </td>
            </tr>
        </table>
    @endif
</body>
</html>
