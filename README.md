# HMW app

Eigen app voor Haan Metal Works: offertes, opdrachten, klokken, planning en facturen.
Boekhouding in Informer.

- Afspraken: `CLAUDE.md`
- Specificaties: `docs/specificatie/`
- Bouwplan: `docs/plan/bouwplan.md`

## Lokaal draaien (ontwikkelaar)
```
composer install
cp .env.example .env
php artisan key:generate
php artisan test
php artisan serve
```
Gebouwd met Laravel 13 op PHP 8.3 (zie `docs/plan/techniek.md`). GitHub draait de tests bij elke pull request.
