<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta name="viewport" content="width=device-width"/>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8"/>
    <title>Alerta de inicio de sesión</title>
</head>
<body style="margin:0;padding:0;background:#ffffff;font-family:Helvetica,Arial,sans-serif;color:#222;">
<table width="100%" cellpadding="0" cellspacing="0" bgcolor="#083667">
    <tr>
        <td align="center" style="padding:16px;color:#ffffff;font-size:14px;font-weight:bold;">
            Compass Bank &amp; Trust Corporation
        </td>
    </tr>
</table>
<table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;padding:24px;">
                <tr>
                    <td>
                        <h2 style="margin:0 0 16px;font-size:22px;font-weight:500;">Alerta de inicio de sesión</h2>
                        <p style="margin:0 0 16px;font-size:14px;line-height:1.5;">
                            Un usuario marcado para seguimiento inició sesión en el sistema. El acceso no fue bloqueado.
                        </p>
                        <p style="margin:0 0 8px;font-size:14px;line-height:1.5;"><strong>Nombre:</strong> {{ trim($usuario->nombre . ' ' . $usuario->apellido) }}</p>
                        <p style="margin:0 0 8px;font-size:14px;line-height:1.5;"><strong>Correo:</strong> {{ $usuario->email }}</p>
                        <p style="margin:0 0 8px;font-size:14px;line-height:1.5;"><strong>Fecha:</strong> {{ $cuando }}</p>
                        <p style="margin:0 0 8px;font-size:14px;line-height:1.5;"><strong>IP:</strong> {{ $ip }}</p>
                        <p style="margin:0;font-size:14px;line-height:1.5;"><strong>Navegador:</strong> {{ $agente }}</p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
