<?php

declare(strict_types=1);

/**
 * @return array<string, string>
 */
function queryOf(string $url): array
{
    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

    return $query;
}

it('builds the authorize URL without the client secret', function (): void {
    $url = klic()->authorizeUrl('state 1');

    expect($url)->toStartWith('https://authorization.kadaster.nl/auth/oauth/v2/authorize?')
        ->and(queryOf($url))->toBe([
            'response_type' => 'code',
            'client_id'     => 'cid-fake',
            'redirect_uri'  => 'https://hub.example.test/v1/oauth/klic/callback',
            'scope'         => 'klic.eto.b2baanvraag',
            'state'         => 'state 1',
        ]);
});

it('adds the client secret only when explicitly asked', function (): void {
    expect(queryOf(klic()->authorizeUrl('s', includeClientSecret: true))['client_secret'])->toBe(CLIENT_SECRET);
});

it('uses the production scope in production', function (): void {
    config()->set('klic.environment', 'production');

    expect(queryOf(klic()->authorizeUrl('s'))['scope'])->toBe('klic.b2baanvraag');
});
