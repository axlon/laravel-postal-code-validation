<?php

namespace Axlon\PostalCodeValidation\Build;

use Generator;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Webmozart\Assert\Assert;

/**
 * @phpstan-type AddressValidationMetadata array{
 *     key: non-empty-string,
 *     zip?: non-empty-string,
 *     zipex?: non-empty-string,
 *     ...<string, mixed>,
 * }
 */
final class Downloader
{
    /**
     * Create a new address validation metadata downloader.
     *
     * @param \Symfony\Contracts\HttpClient\HttpClientInterface $httpClient
     * @return void
     */
    public function __construct(
        private readonly HttpClientInterface $httpClient,
    ) {
    }

    /**
     * Get the address validation metadata for all supported countries.
     *
     * @return Generator<int, AddressValidationMetadata, mixed, void>
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function getCountries(): Generator
    {
        $allCountryCodes = $this->getCountryCodes();

        foreach (array_chunk($allCountryCodes, 10) as $countryCodes) {
            $batch = [];

            foreach ($countryCodes as $countryCode) {
                $batch[] = $this->httpClient->request('GET', "data/$countryCode");
            }

            foreach ($batch as $response) {
                self::validate($data = $response->toArray());

                yield $data;
            }

            usleep(10_000);
        }
    }

    /**
     * Get the supported country codes.
     *
     * @return non-empty-list<non-empty-string>
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    private function getCountryCodes(): array
    {
        $metadata = $this->httpClient->request('GET', 'data')->toArray();
        $countryCodes = explode('~', Assert::stringNotEmpty($metadata['countries'] ?? null));

        Assert::allStringNotEmpty($countryCodes);

        return $countryCodes;
    }

    /**
     * Validate the address validation metadata.
     *
     * @param array<mixed> $data
     * @return void
     * @phpstan-assert AddressValidationMetadata $data
     */
    private static function validate(array $data): void
    {
        Assert::isMap($data);
        Assert::keyExists($data, 'key');
        Assert::stringNotEmpty($data['key']);

        if (array_key_exists('zip', $data)) {
            Assert::stringNotEmpty($data['zip']);
        }

        if (array_key_exists('zipex', $data)) {
            Assert::stringNotEmpty($data['zipex']);
        }
    }
}
