<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Tweestapsverificatie met een code uit een app (Microsoft Authenticator, Google Authenticator e.d.).
 */
class Tweestaps
{
    public function __construct(private Google2FA $google2fa) {}

    public function nieuwGeheim(): string
    {
        return $this->google2fa->generateSecretKey(32);
    }

    /** QR-code (SVG) om het geheim in de app te zetten. */
    public function qrSvg(string $naam, string $geheim): string
    {
        $url = $this->google2fa->getQRCodeUrl(config('app.name'), $naam, $geheim);
        $writer = new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd));

        return $writer->writeString($url);
    }

    /**
     * Controleer een 6-cijferige code. Geeft de tijdstap terug als de code klopt
     * (en nieuwer is dan de vorige gebruikte code), anders null.
     */
    public function controleer(string $geheim, string $code, ?int $laatsteTijdstap): ?int
    {
        $code = preg_replace('/\s+/', '', $code);
        if (! preg_match('/^\d{6}$/', $code)) {
            return null;
        }

        $tijdstap = $this->google2fa->verifyKeyNewer($geheim, $code, $laatsteTijdstap ?? 0, 1);

        return is_int($tijdstap) ? $tijdstap : null;
    }

    /** @return list<string> 8 nieuwe herstelcodes, bijv. "K7QM-2XPA". */
    public function nieuweHerstelcodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 8; $i++) {
            $codes[] = Str::upper(Str::random(4)).'-'.Str::upper(Str::random(4));
        }

        return $codes;
    }

    /** @param list<string> $codes @return list<string> */
    public function hashHerstelcodes(array $codes): array
    {
        return array_map(fn (string $c) => hash('sha256', Str::upper(trim($c))), $codes);
    }

    /** Gebruik een herstelcode (eenmalig). Geeft true als hij klopte. */
    public function gebruikHerstelcode(User $user, string $code): bool
    {
        $hash = hash('sha256', Str::upper(trim($code)));
        $codes = $user->tweestaps_herstelcodes ?? [];
        $index = array_search($hash, $codes, true);
        if ($index === false) {
            return false;
        }

        unset($codes[$index]);
        $user->tweestaps_herstelcodes = array_values($codes);
        $user->save();

        return true;
    }
}
