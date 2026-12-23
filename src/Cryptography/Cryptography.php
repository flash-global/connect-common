<?php

namespace Fei\Service\Connect\Common\Cryptography;

use phpseclib3\Crypt\RSA;
use phpseclib3\File\X509;

/**
 * Class Cryptography
 *
 * @package Fei\Service\Connect\Common\Cryptography
 */
class Cryptography
{
    /**
     * Encrypt contents with the recipient's X.509 certificate
     *
     * @param string $contents
     * @param string $certificate
     *
     * @return string
     */
    public function encrypt($contents, $certificate)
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

        $rsa = $this->withLegacyEncryption($rsa);

        $length = (($rsa->getLength() + 7) >> 3) - 2 * 20 - 2;
        if ($length <= 0) {
            return false;
        }

        // phpseclib 2 encrypted the contents block by block: phpseclib 3 only encrypts one block
        $encrypted = '';
        foreach (str_split($contents, $length) ?: [''] as $block) {
            $encrypted .= $rsa->encrypt($block);
        }

        return $encrypted;
    }

    /**
     * Decrypt encrypted contents with the recipient's private key
     *
     * @param string $encrypted
     * @param string $privateKey
     *
     * @return string
     */
    public function decrypt($encrypted, $privateKey)
    {
        try {
            $rsa = $this->withLegacyEncryption(RSA::load($privateKey));
        } catch (\Exception $e) {
            // phpseclib 2 returned false when the key could not be loaded
            return false;
        }

        $length = ($rsa->getLength() + 7) >> 3;

        $blocks = str_split($encrypted, $length);
        $blocks[count($blocks) - 1] = str_pad($blocks[count($blocks) - 1], $length, chr(0), STR_PAD_LEFT);

        $contents = '';
        foreach ($blocks as $block) {
            try {
                $contents .= $rsa->decrypt($block);
            } catch (\Exception $e) {
                // phpseclib 2 returned false when a block could not be decrypted
                return false;
            }
        }

        return $contents;
    }

    /**
     * Returns the key set up as phpseclib 2 did by default: RSAES-OAEP with SHA-1 (hash and mask generation)
     *
     * @param RSA $rsa
     *
     * @return RSA
     */
    protected function withLegacyEncryption($rsa)
    {
        return $rsa->withPadding(RSA::ENCRYPTION_OAEP)->withHash('sha1')->withMGFHash('sha1');
    }
}
