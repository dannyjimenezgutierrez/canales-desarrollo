<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN"
    "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="x-apple-disable-message-reformatting">
    <title>{{ $asunto }}</title>
</head>
<body style="width:100%; margin:0; padding:0; background-color:#eef2f5; -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%;">
    <div style="display:none; max-height:0; overflow:hidden; opacity:0; color:transparent;">
        {{ $asunto }} — Información de Compass Bank &amp; Trust Corporation.
    </div>

    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%"
           style="width:100%; border-collapse:collapse; background-color:#eef2f5;">
        <tr>
            <td align="center" style="padding:28px 12px;">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="640"
                       style="width:100%; max-width:640px; border-collapse:collapse; background-color:#ffffff;">
                    <tr>
                        <td align="center" style="padding:26px 20px 30px;">
                            <img src="{{ $message->embedData($imagenData, $imagenNombre, $imagenMime) }}"
                                 alt="{{ $asunto }}"
                                 width="{{ $anchoVisual }}"
                                 border="0"
                                 style="display:block; width:100%; max-width:{{ $anchoVisual }}px; height:auto; margin:0 auto; border:0;">
                        </td>
                    </tr>

                    <tr>
                        <td align="center"
                            style="padding:24px 30px; background-color:#f7f9fa; border-top:1px solid #dbe3e8; color:#5f6f7a; font-family:Arial, Helvetica, sans-serif;">
                            <p style="margin:0 0 10px; font-size:12px; line-height:18px;">
                                Este correo fue enviado por Compass Bank &amp; Trust Corporation.
                            </p>
                            <p style="margin:0 0 12px; font-size:11px; line-height:17px; color:#7b8992;">
                                Por su seguridad, nunca solicitaremos contraseñas ni códigos de acceso por correo electrónico.
                            </p>
                            <p style="margin:0; font-size:11px; line-height:17px;">
                                <a href="https://www.compass-bank.com"
                                   style="color:#0b5f91; text-decoration:none;">www.compass-bank.com</a>
                                &nbsp;&nbsp;|&nbsp;&nbsp;
                                <a href="https://online.compass-bank.com"
                                   style="color:#0b5f91; text-decoration:none;">Banca en línea</a>
                            </p>
                            <p style="margin:12px 0 0; font-size:10px; line-height:16px; color:#98a3aa;">
                                &copy; {{ date('Y') }} Compass Bank &amp; Trust Corporation. Todos los derechos reservados.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
