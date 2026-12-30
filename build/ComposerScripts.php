<?php

namespace Axlon\PostalCodeValidation\Build;

use Symfony\Component\HttpClient\HttpClient;

final class ComposerScripts
{
    /**
     * Build the package resources.
     *
     * @return void
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\DecodingExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     * @throws \Symfony\Component\VarExporter\Exception\ExceptionInterface
     */
    public static function build(): void
    {
        $httpClient = HttpClient::createForBaseUri('https://chromium-i18n.appspot.com/ssl-address/', [
            'headers' => ['Accept' => 'application/json'],
            'max_duration' => 10,
        ]);

        $downloader = new Downloader($httpClient);
        $writer = new ResourceWriter();

        $writer->write(
            $downloader->getCountries(),
            __DIR__ . '/../tests/Fixtures/examples.php',
            __DIR__ . '/../resources/patterns.php',
        );
    }
}
