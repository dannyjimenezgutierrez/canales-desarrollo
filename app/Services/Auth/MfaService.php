<?php

namespace App\Services\Auth;

use App\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class MfaService
{
    const ISSUER = 'Compass Canales';

    const RECOVERY_WORDS = 6;

    /**
     * @var \PragmaRX\Google2FA\Google2FA
     */
    protected $google2fa;

    public function __construct()
    {
        $this->google2fa = new Google2FA();
    }

    /**
     * @return string
     */
    public function generateSecret()
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /**
     * @param \App\User $user
     * @param string $secret
     * @return string
     */
    public function qrSvg(User $user, $secret)
    {
        $writer = new Writer(new ImageRenderer(
            new RendererStyle(180, 1),
            new SvgImageBackEnd()
        ));

        return $writer->writeString($this->google2fa->getQRCodeUrl(self::ISSUER, $user->email, $secret));
    }

    /**
     * @param string $secret
     * @return string
     */
    public function formatSecret($secret)
    {
        return trim(chunk_split($secret, 4, ' '));
    }

    /**
     * @param string $secret
     * @param string $code
     * @param int|null $lastTimestamp
     * @return int|false
     */
    public function verify($secret, $code, $lastTimestamp = null)
    {
        $code = preg_replace('/\s+/', '', (string) $code);

        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $result = $this->google2fa->verifyKeyNewer($secret, $code, $lastTimestamp ? (int) $lastTimestamp : 0);

        if ($result === false) {
            return false;
        }

        if ($result === true) {
            return $this->google2fa->getTimestamp();
        }

        return (int) $result;
    }

    /**
     * @param \App\User $user
     * @param string $code
     * @return int|false
     */
    public function verifyUser(User $user, $code)
    {
        try {
            $secret = decrypt($user->mfa_secret);
        } catch (\Throwable $e) {
            return false;
        }

        return $this->verify($secret, $code, $user->mfa_last_ts);
    }

    /**
     * @return array{words: array, hash: string}
     */
    public function generateRecoveryPhrases()
    {
        $words = $this->randomWords(self::RECOVERY_WORDS);

        return [
            'words' => $words,
            'hash' => Hash::make(implode(' ', $words)),
        ];
    }

    /**
     * @param \App\User $user
     * @param string $phrase
     * @return bool
     */
    public function recoveryMatches(User $user, $phrase)
    {
        $payload = $this->recoveryPayload($user);

        if ($payload === null) {
            return false;
        }

        if (isset($payload['v']) && (int) $payload['v'] === 2 && isset($payload['hash']) && is_string($payload['hash'])) {
            $normalized = $this->normalizePhrase($phrase);

            return $normalized !== '' && Hash::check($normalized, $payload['hash']);
        }

        if (!$this->isHashList($payload)) {
            return false;
        }

        $legacy = $this->normalizeRecoveryCode($phrase);

        if (strlen($legacy) < 8) {
            return false;
        }

        foreach ($payload as $hash) {
            if (is_string($hash) && Hash::check($legacy, $hash)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param \App\User $user
     * @return void
     */
    public function clearConfirmedMfa(User $user)
    {
        $user->mfa_secret = null;
        $user->mfa_recovery_codes = null;
        $user->mfa_last_ts = null;
        $user->mfa_confirmed_at = null;
        $user->save();
    }

    /**
     * @param string $phrase
     * @return string
     */
    public function normalizePhrase($phrase)
    {
        $phrase = mb_strtolower((string) $phrase, 'UTF-8');
        $phrase = strtr($phrase, [
            'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        ]);
        $phrase = preg_replace('/[^a-z0-9]+/', ' ', $phrase);

        return trim(preg_replace('/\s+/', ' ', $phrase));
    }

    /**
     * @param \App\User $user
     * @return array|null
     */
    protected function recoveryPayload(User $user)
    {
        if (empty($user->mfa_recovery_codes)) {
            return null;
        }

        try {
            $payload = json_decode(decrypt($user->mfa_recovery_codes), true);
        } catch (\Throwable $e) {
            return null;
        }

        return is_array($payload) ? $payload : null;
    }

    /**
     * @param array $payload
     * @return bool
     */
    protected function isHashList(array $payload)
    {
        if ($payload === [] || isset($payload['v'])) {
            return false;
        }

        foreach ($payload as $hash) {
            if (!is_string($hash)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param string $code
     * @return string
     */
    protected function normalizeRecoveryCode($code)
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $code));
    }

    /**
     * @param int $count
     * @return array
     */
    protected function randomWords($count)
    {
        $pool = $this->wordList();
        $picked = [];

        for ($i = 0; $i < $count; $i++) {
            $index = random_int(0, count($pool) - 1);
            $picked[] = $pool[$index];
            array_splice($pool, $index, 1);
        }

        return $picked;
    }

    /**
     * @return array
     */
    protected function wordList()
    {
        return [
            'mesa', 'norte', 'rio', 'casa', 'loma', 'puente', 'sol', 'luna',
            'playa', 'monte', 'valle', 'bosque', 'piedra', 'nube', 'viento', 'fuego',
            'agua', 'tierra', 'cielo', 'mar', 'isla', 'barco', 'ancla', 'faro',
            'puerto', 'calle', 'plaza', 'jardin', 'fuente', 'reloj', 'libro', 'llave',
            'puerta', 'ventana', 'techo', 'silla', 'lampara', 'cuadro', 'espejo', 'camino',
            'sendero', 'cerro', 'cueva', 'laguna', 'arroyo', 'pradera', 'trigo', 'maiz',
            'cacao', 'cafe', 'mango', 'limon', 'naranja', 'uva', 'palma', 'roble',
            'cedro', 'pino', 'laurel', 'olivo', 'rosa', 'lirio', 'abeja', 'garza',
            'delfin', 'tortuga', 'caballo', 'venado', 'zorro', 'gato', 'perro', 'lobo',
            'aguila', 'buho', 'paloma', 'trucha', 'sierra', 'cobre', 'plata', 'oro',
            'bronce', 'arena', 'sal', 'miel', 'pan', 'queso', 'leche', 'huevo',
            'arroz', 'frijol', 'papa', 'tomate', 'cebolla', 'ajo', 'pimienta', 'canela',
            'vainilla', 'azucar', 'harina', 'aceite', 'vinagre', 'botella', 'vaso', 'plato',
            'cuchara', 'tenedor', 'cuchillo', 'mantel', 'sarten', 'horno', 'estufa', 'nevera',
            'patio', 'corral', 'granja', 'establo', 'molino', 'silo', 'cerca', 'porton',
            'bandera', 'tambor', 'flauta', 'violin', 'guitarra', 'trompeta', 'campana', 'silbato',
            'mapa', 'brujula', 'timon', 'vela', 'cabo', 'nudo', 'red', 'anzuelo',
        ];
    }
}
