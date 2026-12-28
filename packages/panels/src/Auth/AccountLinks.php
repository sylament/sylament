<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth;

use DateInterval;
use LogicException;
use SensitiveParameter;
use Symfony\Component\HttpFoundation\Exception\SignedUriException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\UriSigner;

/**
 * Signs the links the account emails carry, which expire after an hour and hold only while their version does: what the
 * link depends on (a user's key, its stored password hash), folded into the signature and never shown in the URL.
 *
 * @internal
 */
class AccountLinks
{
    public const int LIFETIME_MINUTES = 60;

    /**
     * The query parameter FrameworkBundle's `uri_signer` writes a signature to.
     */
    private const string SIGNATURE_PARAMETER = '_hash';

    public function __construct(
        private readonly UriSigner $uriSigner,
    ) {}

    public function sign(string $url, #[SensitiveParameter] string ...$version): string
    {
        return $this->uriSigner->sign($url, new DateInterval('PT' . self::LIFETIME_MINUTES . 'M'), $this->joinVersion($version));
    }

    public function isValid(string $url, #[SensitiveParameter] string ...$version): bool
    {
        return $this->uriSigner->check($url, $this->joinVersion($version));
    }

    /**
     * @throws SignedUriException when the request's URL is unsigned, forged, expired or of another version
     */
    public function verify(Request $request, #[SensitiveParameter] string ...$version): void
    {
        $this->uriSigner->verify($request, $this->joinVersion($version));
    }

    /**
     * Names a signed link without giving it away: a hash of its signature, which does not lead back to the link.
     *
     * @throws LogicException when the URL is not signed
     */
    public function getFingerprint(string $url): string
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $signature = $query[self::SIGNATURE_PARAMETER] ?? null;

        if (! is_string($signature)) {
            throw new LogicException('The URL is not signed, so it has no fingerprint.');
        }

        return hash('sha256', $signature);
    }

    /**
     * @param array<string> $version
     */
    private function joinVersion(#[SensitiveParameter] array $version): string
    {
        // Security: a list keeps its parts apart, so no two versions of several parts give one string.
        return json_encode(array_values($version), JSON_THROW_ON_ERROR);
    }
}
