<?php

namespace Axlon\PostalCodeValidation\Build;

use RuntimeException;
use Symfony\Component\VarExporter\VarExporter;

/**
 * @phpstan-import-type AddressValidationMetadata from \Axlon\PostalCodeValidation\Build\Downloader
 */
final class ResourceWriter
{
    /**
     * The header for generated files.
     */
    private const HEADER = <<<'PHP'
        <?php

        /*
        | This file contains data derived from Google's Address Validation Metadata (CC-BY 4.0).
        | For attribution and licensing information, see the README.
        |
        | This file is generated automatically. Please do not edit it directly;
        | pull requests containing changes to this file will not be accepted.
        */

        PHP;

    /**
     * Write the validation patterns and example postal codes.
     *
     * @param iterable<AddressValidationMetadata> $countries
     * @param string $examplesPath
     * @param string $patternsPath
     * @return void
     * @throws \Symfony\Component\VarExporter\Exception\ExceptionInterface
     */
    public function write(iterable $countries, string $examplesPath, string $patternsPath): void
    {
        $examples = [];
        $patterns = [];

        foreach ($countries as $country) {
            $key = $country['key'];

            if (!isset($country['zip'])) {
                $patterns[$key] = null;
                continue;
            }

            $patterns[$key] = "/^(?:{$country['zip']})\\z/i";

            if (isset($country['zipex'])) {
                $examples[$key] = explode(',', $country['zipex'])[0];
            }
        }

        $this->writeResource($examplesPath, $examples);
        $this->writeResource($patternsPath, $patterns);
    }

    /**
     * Write a PHP resource file with the given data.
     *
     * @param array<array-key, string|null> $data
     * @throws \Symfony\Component\VarExporter\Exception\ExceptionInterface
     */
    private function writeResource(string $path, array $data): void
    {
        $contents = self::HEADER . "\nreturn " . stripslashes(VarExporter::export($data)) . ";\n";

        if (file_put_contents($path, $contents, LOCK_EX) !== strlen($contents)) {
            throw new RuntimeException("Unable to write to file: $path");
        }
    }
}
