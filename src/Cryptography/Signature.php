<?php

namespace Fei\Service\Connect\Common\Cryptography;

use phpseclib3\Crypt\RSA;
use phpseclib3\File\X509;

/**
 * Class Signature
 *
 * @package Fei\Service\Connect\Common\Cryptography
 */
class Signature
{
    /**
     * Sign contents
     *
     * @param string $contents
     * @param string $privateKey
     *
     * @return string
     */
    public function sign($contents, $privateKey)
    {
        try {
            $rsa = RSA::load($privateKey);
        } catch (\Exception $e) {
            // phpseclib 2 returned false when the key could not be loaded
            return false;
        }

        // PKCS#1 v1.5 signature with SHA-1, as phpseclib 2 did by default
        return $rsa->withPadding(RSA::SIGNATURE_PKCS1)->withHash('sha1')->sign($contents);
    }

    /**
     * Verify signature
     *
     * @param string $contents
     * @param string $signature
     * @param string $certificate X.509 certificate
     *
     * @return bool
     */
    public function verify($contents, $signature, $certificate)
    {
        try {
            $x509 = new X509();
            $x509->loadX509($certificate);

            $rsa = $x509->getPublicKey();
        } catch (\Exception $e) {
            $rsa = false;
        }

        // phpseclib 2 returned false when the key could not be loaded
        if (!$rsa) {
            return false;
        }

        // PKCS#1 v1.5 signature with SHA-1, as phpseclib 2 did by default
        return $rsa->withPadding(RSA::SIGNATURE_PKCS1)->withHash('sha1')->verify($contents, $signature);
    }
}
