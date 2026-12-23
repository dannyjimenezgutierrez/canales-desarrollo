<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <meta name="viewport" content="width=device-width"/>
    @php
        $fechaProceso = \Carbon\Carbon::now()->format('d/m/Y');
    @endphp
    <title>TASA {{ $fechaProceso }}</title>
</head>
<body style="margin:0;padding:0;background-color:#F4F6F9;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#F4F6F9">
    <tr>
        <td align="center" style="padding:40px 16px;">
            <table role="presentation" width="560" cellpadding="0" cellspacing="0" bgcolor="#FFFFFF" style="width:560px;max-width:560px;background-color:#FFFFFF;border:1px solid #E3E8EF;border-radius:16px;">
                <tr>
                    <td bgcolor="#1D4EA8" height="4" style="height:4px;font-size:0;line-height:0;background-color:#1D4EA8;background-image:linear-gradient(90deg,#8FB7EA 0%,#1D4EA8 52%,#0B1220 100%);border-radius:16px 16px 0 0;">&nbsp;</td>
                </tr>
                <tr>
                <td align="center" bgcolor="#FFFFFF" style="background-color:#FFFFFF;padding:22px 32px 8px 32px;text-align:center;">
                  <img src="https://cdn.sanity.io/images/cuoym1pi/production/b1a3a289a836ae12a3a0d90bf16e2d05a506a7e8-459x136.png?rect=19,14,103,103&w=128&h=128&fit=crop&q=90" 
                  width="56" height="56" alt="Compass Bank &amp; Trust" style="border:0;width:56px;height:56px;margin:0 auto;display:block;">
                </td>
                </tr>
                <tr>
                    <td bgcolor="#FFFFFF" style="background-color:#FFFFFF;padding:28px 32px 8px 32px;">
                        <p style="margin:0 0 12px 0;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:15px;line-height:1.6;color:#39424F;">
                            Buen día.
                        </p>
                        <p style="margin:0;font-family:'Instrument Sans',Helvetica,Arial,sans-serif;font-size:15px;line-height:1.25;font-weight:600;letter-spacing:-0.02em;color:#1A2029;">
                            Se procedió a actualizar la tasa del día {{ $fechaProceso }}.
                        </p>
                    </td>
                </tr>
                <tr>
                    <td bgcolor="#FFFFFF" style="background-color:#FFFFFF;padding:20px 32px 8px 32px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#F7F9FC" style="background-color:#F7F9FC;border:1px solid #E3E8EF;border-radius:12px;">
                            <tr>
                                <td style="padding:4px 0;">
                                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                        <tr>
                                            <td align="center" style="padding:12px 16px;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:11.5px;letter-spacing:0.1em;text-transform:uppercase;font-weight:700;color:#5B6674;text-align:center;">
                                                Moneda
                                            </td>
                                            <td align="center" style="padding:12px 16px;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:11.5px;letter-spacing:0.1em;text-transform:uppercase;font-weight:700;color:#5B6674;text-align:center;">
                                                Aplicada
                                            </td>
                                        </tr>
                                        @foreach($rates as $rate)
                                            <tr>
                                                <td align="center" style="padding:16px;border-top:1px solid #E3E8EF;font-family:'Instrument Sans',Helvetica,Arial,sans-serif;font-size:18px;font-weight:600;letter-spacing:-0.02em;color:#1A2029;text-align:center;">
                                                    {{ $rate['moneda'] }}
                                                </td>
                                                <td align="center" style="padding:16px;border-top:1px solid #E3E8EF;font-family:'Instrument Sans',Helvetica,Arial,sans-serif;font-size:18px;font-weight:600;color:#1A2029;font-variant-numeric:tabular-nums;text-align:center;">
                                                    {{ $rate['cotizacion_aplicar'] }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td bgcolor="#FFFFFF" style="background-color:#FFFFFF;padding:24px 32px 8px 32px;">
                        <p style="margin:0 0 8px 0;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;font-weight:700;color:#1D4EA8;">
                            Fuente
                        </p>
                        <p style="margin:0 0 12px 0;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:15px;line-height:1.6;color:#39424F;">
                            Investing.
                            <a href="https://www.investing.com/currencies/" style="color:#2E85C8;text-decoration:none;margin-left:8px;">Sitio de divisas</a>
                        </p>
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" bgcolor="#F7F9FC" style="background-color:#F7F9FC;border:1px solid #E3E8EF;border-radius:12px;">
                            <tr>
                                <td style="padding:12px 16px;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:14px;line-height:1.6;">
                                    <a href="https://www.investing.com/currencies/eur-usd" style="color:#1D4EA8;text-decoration:none;">EUR/USD</a>
                                </td>
                            </tr>
                            <tr>
                                <td style="padding:0 16px 12px 16px;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:14px;line-height:1.6;">
                                    <a href="https://www.investing.com/currencies/gbp-usd" style="color:#1D4EA8;text-decoration:none;">GBP/USD</a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td bgcolor="#FFFFFF" style="background-color:#FFFFFF;padding:24px 32px 8px 32px;">
                        <p style="margin:0 0 12px 0;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:12px;letter-spacing:0.14em;text-transform:uppercase;font-weight:700;color:#1D4EA8;">
                            Captura de origen
                        </p>
                        <img src="{{ $message->embedData($imageData, $imageName, $imageMime) }}"
                             alt="Captura de Investing del {{ $fechaProceso }}"
                             width="496"
                             style="display:block;width:100%;max-width:496px;height:auto;border:1px solid #E3E8EF;border-radius:12px;">
                    </td>
                </tr>
                <tr>
                    <td align="center" bgcolor="#0B1220" style="background-color:#0B1220;padding:20px 32px 28px 32px;border-radius:0 0 16px 16px;">
                        <p style="margin:0 0 6px 0;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:12px;line-height:1.45;font-weight:700;color:#B4C1D2;text-align:center;">
                            Compass Bank &amp; Trust Corporation
                        </p>
                        <p style="margin:0 0 6px 0;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:11px;line-height:1.45;color:#8A97AA;text-align:center;">
                            4 Castle Street, First floor, Roseau, Commonwealth of Dominica.
                        </p>
                        <p style="margin:0;font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif;font-size:11px;line-height:1.45;color:#8A97AA;text-align:center;">
                            001 (767) 449-9272 / 001 (786) 408-8178 ·
                            <a href="mailto:atencionalcliente@compass-bank.com" style="color:#2E85C8;text-decoration:none;">atencionalcliente@compass-bank.com</a>
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
