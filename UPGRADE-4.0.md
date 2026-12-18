# Upgrade from 3.x to 4.0

4.0 makes the package installable and running on PHP 8.3 to 8.5. The classes, methods and
their behaviour are the ones of 3.3.2; the changes below are those imposed by PHP or by the
new major versions of the dependencies.

## Requirements

| | 3.3 | 4.0 |
|---|---|---|
| PHP | >=7.0 | ^8.3 |
| fei/entities | ^1.0 | `migration-php-8.5` branch (future 3.0) |
| zendframework/zend-diactoros ^1.4 | | laminas/laminas-diactoros ^3.10 |
| zendframework/zend-permissions-acl ^2.6 | | laminas/laminas-permissions-acl ^2.19 |
| egulias/email-validator | ~2.1 | ^4.0 |
| league/fractal | ^0.14 | ^0.20.2 \|\| ^0.21 |
| doctrine/collections | ^1.4 | ^2.6 \|\| ^3.1 |
| doctrine/annotations | ^1.4 | ^1.14 \|\| ^2.0 |
| phpseclib/phpseclib | ^2.0 | ^3.0.59 |

## What an application has to check

- **Zend to Laminas.** `MessageRequest`, `MessageResponse`, `MessageServerRequest` and
  `MessageServerRequestFactory` now extend the `Laminas\Diactoros` classes, and `User`
  implements `Laminas\Permissions\Acl\Role\RoleInterface`. Type hints or `instanceof`
  checks written against `Zend\Diactoros\...` or `Zend\Permissions\Acl\...` must be
  renamed. The HTTP messages follow psr/http-message 2.
- **`MessageServerRequestFactory::fromGlobals()`** has the signature of laminas-diactoros 3:
  explicit nullable arrays, an optional sixth `$requestFilter` argument and the
  `ServerRequestInterface` return type. Without a filter the request is built as in 3.x
  (`X-Forwarded-Proto: https` still switches the URI scheme to https, the other
  `X-Forwarded-*` headers are not used). A class overriding this method must adopt the
  same signature.
- **league/fractal 0.20+** types the `$availableIncludes` / `$defaultIncludes` properties
  of `TransformerAbstract` as `array`: application transformers that redeclare them must
  add the `array` type. The transformers of this package are not concerned.
- **E-mail validation** (`UserValidator`, `EmailConfigurationValidator`) still uses
  `RFCValidation`, now from egulias/email-validator 4, which is stricter on malformed
  domains. Out of 78 sample addresses, 6 change: `john@exam_ple.com`, `john@example.com `
  (trailing space), a 64 character domain label, `john@example.com(comment)` and
  `john@example.com?x=1` are now rejected, `john@(comment)example.com` is now accepted.
- **doctrine/annotations.** The mapping annotations of the entities are not imported
  (`@Entity`, `@Column`...): only the `SimpleAnnotationReader` of doctrine/annotations 1.x
  (Doctrine ORM 2) reads them, which is why 1.14 and doctrine/collections 2.6 stay allowed.

- **phpseclib 3.** The cryptography classes keep their methods and produce the same
  material as with phpseclib 2: RSAES-OAEP / SHA-1 encryption by blocks, PKCS#1 v1.5 / SHA-1
  signatures, PKCS#1 private keys, sha1WithRSAEncryption certificates. Keys, certificates,
  signatures and encrypted messages are interchangeable with those of 3.3.2, in both
  directions, and unloadable keys or certificates still give `false`. One difference:
  `X509CertificateGen::createX509Certificate()` throws when the private key cannot be loaded,
  where it returned an unusable certificate. An application that uses phpseclib itself must
  move to the `phpseclib3` namespace, since both majors cannot be installed together.

## Unchanged

- Entities, messages, validators, transformers and their JSON / array output.
