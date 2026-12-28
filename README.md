# Aplikacion për menaxhimin e qendrës së fitnesit

## Teknologjitë
- HTML, CSS dhe JavaScript
- PHP
- MySQL

## Si starton
1. Vendos folderin në `htdocs` të XAMPP.
2. Nis Apache dhe MySQL nga XAMPP.
3. Hap phpMyAdmin dhe importo `schema.sql`.
4. Hap `http://localhost/F/login.php`.

## Llogaritë për testim
- Administrator: `admin@fitness.com` / `admin123`
- Përdoruesi: krijo një llogari përmes `register.php`.

Administratorët mund të shtojnë, ndryshojnë dhe fshijnë anëtarë.
Përdoruesit normalë shohin vetëm anëtarësimin e tyre.

Nëse MySQL ka emër përdoruesi/fjalëkalim të ndryshëm, ndrysho vlerat në fillim të `api.php`.
