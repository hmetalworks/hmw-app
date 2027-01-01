<?php

namespace App\Verzenden;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Stap 2d: mail versturen via Microsoft 365 (Graph API), vanaf info@h-metalworks.nl. De mail komt in
 * "Verzonden items" in Outlook. Buiten productie (testsite) gaat elke mail naar het testadres, nooit naar een klant.
 */
final class Microsoft365
{
    public static function ingesteld(): bool
    {
        $c = config('services.microsoft');

        return filled($c['tenant'] ?? null) && filled($c['client_id'] ?? null) && filled($c['client_secret'] ?? null);
    }

    public static function isTest(): bool
    {
        return (bool) config('services.microsoft.testmodus', true);
    }

    /** Waar een mail in deze omgeving echt heen gaat. */
    public static function testAdres(): string
    {
        return config('services.microsoft.test_aan') ?: config('services.microsoft.afzender');
    }

    /**
     * @param  list<string>  $aan
     * @param  list<string>  $cc
     * @param  array<string, string>  $bijlagen  bestandsnaam => inhoud
     * @return array{aan: list<string>, cc: list<string>, onderwerp: string} wat er echt verstuurd is
     */
    public static function verstuur(array $aan, array $cc, string $onderwerp, string $tekst, array $bijlagen): array
    {
        if (! self::ingesteld()) {
            throw new RuntimeException('Versturen via Microsoft 365 is nog niet ingesteld.');
        }
        if (self::isTest()) {
            $onderwerp = '[TEST, was aan: '.implode(', ', array_merge($aan, $cc)).'] '.$onderwerp;
            $aan = [self::testAdres()];
            $cc = [];
        }

        $adressen = fn (array $lijst) => array_map(fn ($a) => ['emailAddress' => ['address' => $a]], $lijst);
        $bericht = [
            'message' => [
                'subject' => $onderwerp,
                'body' => ['contentType' => 'Text', 'content' => $tekst],
                'toRecipients' => $adressen($aan),
                'ccRecipients' => $adressen($cc),
                'attachments' => array_map(fn ($naam, $inhoud) => [
                    '@odata.type' => '#microsoft.graph.fileAttachment',
                    'name' => $naam,
                    'contentType' => 'application/pdf',
                    'contentBytes' => base64_encode($inhoud),
                ], array_keys($bijlagen), $bijlagen),
            ],
            'saveToSentItems' => true,
        ];

        $afzender = rawurlencode(config('services.microsoft.afzender'));
        $token = self::token();
        $antwoord = Http::withToken($token)->timeout(30)
            ->post("https://graph.microsoft.com/v1.0/users/{$afzender}/sendMail", $bericht);
        if (! $antwoord->successful()) {
            // Sleutel niet bewaren: na een aanpassing in Entra moet de volgende poging een nieuwe ophalen.
            Cache::forget('microsoft365-token');
            $uitleg = '';
            if (in_array($antwoord->status(), [401, 403], true) && ! in_array('Mail.Send', self::rollen($token), true)) {
                $uitleg = ' De app heeft nog geen toestemming om te mailen: in Entra bij HMW app › API-machtigingen moet Mail.Send'
                    .' staan als type "Toepassing" met status "Verleend". Probeer het daarna opnieuw.';
            }
            throw new RuntimeException('Microsoft 365 weigerde de mail ('.$antwoord->status().': '
                .($antwoord->json('error.message') ?? 'onbekende fout').').'.$uitleg);
        }

        return ['aan' => $aan, 'cc' => $cc, 'onderwerp' => $onderwerp];
    }

    /** Rollen (toepassingsmachtigingen) in de sleutel van Microsoft, om een duidelijke foutmelding te geven. */
    public static function rollen(string $token): array
    {
        $delen = explode('.', $token);
        $inhoud = count($delen) === 3 ? json_decode(base64_decode(strtr($delen[1], '-_', '+/')), true) : null;

        return is_array($inhoud['roles'] ?? null) ? $inhoud['roles'] : [];
    }

    private static function token(): string
    {
        return Cache::remember('microsoft365-token', now()->addMinutes(50), function () {
            $c = config('services.microsoft');
            $antwoord = Http::asForm()->timeout(20)->post("https://login.microsoftonline.com/{$c['tenant']}/oauth2/v2.0/token", [
                'grant_type' => 'client_credentials',
                'client_id' => $c['client_id'],
                'client_secret' => $c['client_secret'],
                'scope' => 'https://graph.microsoft.com/.default',
            ]);
            if (! $antwoord->successful() || ! $antwoord->json('access_token')) {
                throw new RuntimeException('Inloggen bij Microsoft 365 mislukt ('.$antwoord->status().'): controleer tenant, client-id en geheim.');
            }

            return $antwoord->json('access_token');
        });
    }
}
