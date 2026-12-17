# SuluSU Voice — Deployment Guide

## 1. Pre-flight Checklist

- [ ] All 20 development steps complete
- [ ] `admin/selftest.php` reports all checks green
- [ ] Backup created (download via `tools/backup.php`)
- [ ] No PHP errors/warnings on any page
- [ ] Remove `admin/selftest.php` and `tools/backup.php` (or restrict access)
- [ ] Remove `seed_test_data.sql` and `gen_hash.php` if present

## 2. Server Requirements

- PHP 7.4+ (8.1 recommended)
- MySQL 5.7+ / MariaDB 10.4+
- Apache with `mod_rewrite` + `mod_headers`
- Extensions: `pdo_mysql`, `fileinfo`, `zip`, `mbstring`, `openssl`
- HTTPS certificate (Let's Encrypt is fine)

## 3. Upload Files

1. Upload the entire `sulusu_feedback_system/` folder to your web root (e.g. `/var/www/html/`).
2. Set permissions: