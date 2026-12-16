# Changelog

### v2.2.0
- **Sécurité** : URL `thumbnail_serve` signées (HMAC converter + src, clé `%kernel.secret%`),
  activées par défaut (`sign_urls`, `secret`). Une URL non signée ou modifiée ne génère rien et
  ne redirige pas : elle reçoit le placeholder / pixel. Empêche de remplir le disque (ou le quota
  d'inodes) en faisant varier `src`. La fonction Twig `thumbnail()` signe automatiquement ; seules
  les URL construites à la main doivent utiliser `ServeUrlSigner`.
- Tests : assertions `Cache-Control` basées sur les directives (Symfony normalise l'ordre).

### dev part 2
Transformation en bundle symfony, accrochage au contener de dépendances de symfony

### dev part 1
Creation des class model et des objects value + creation des testes unitaires.
**Travail en TDD**