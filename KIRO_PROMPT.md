# Prompt untuk Kiro - Lanjutkan dan perbaiki Jajanin Aja

## Peran

Kamu adalah coding agent yang melanjutkan pengembangan aplikasi Laravel **Jajanin Aja**. Baca seluruh repository dan kerjakan item yang belum selesai. Jangan mengulang pekerjaan yang sudah selesai. Jangan menghapus atau menulis ulang fitur lama tanpa alasan yang jelas.

## Tujuan

Jadikan aplikasi lebih siap untuk sidang dan production-like, terutama:

- chat real-time yang benar-benar WebSocket
- server push notification yang benar-benar bekerja saat aplikasi ditutup
- queue worker dan scheduler production
- deployment checklist
- monitoring/error tracking
- account privacy/data deletion
- admin/reporting
- accessibility/mobile/PWA
- fitur nice-to-have yang masih tersisa

## Aturan kerja

1. Inspect repository terlebih dahulu. Jangan asumsi.
2. Jangan redo fitur yang sudah selesai.
3. Ikuti pola Laravel yang sudah ada.
4. Gunakan Laravel 13 / PHP 8.3 APIs yang sesuai.
5. Jangan commit secret, VAPID private key, API key, password, atau credential.
6. Jangan mengubah `.env` production atau menulis secret ke source code.
7. Jangan menghapus data user/produk tanpa approval.
8. Untuk perubahan database, buat migration yang aman dan reversible bila memungkinkan.
9. Untuk perubahan HTTP, tambahkan feature test.
10. Untuk perubahan authorization/tenant isolation, test cross-tenant.
11. Jalankan test terkecil terlebih dahulu, lalu full suite.
12. Jalankan Pint untuk PHP yang diubah.
13. Jalankan `npm run build` untuk perubahan frontend.
14. Jika dependency baru diperlukan, update composer/package manifest dan lockfile.
15. Jika external credential/service tidak tersedia, jangan menebak; stop dan laporkan kebutuhan credential.
16. Beri ringkasan akhir: apa yang selesai, apa yang belum, dan command verifikasi.

## Status saat ini

### Sudah selesai dan jangan redo

- Email verification dan password reset.
- Login throttling dan account lockout.
- 2FA seller/admin dengan recovery codes.
- Cancel/reject/refund, timeout pembayaran 30 menit.
- Estimated pickup, order timeline, audit status log.
- Stock/sold out dan stock decrement/restore.
- Variant/add-on menu.
- Bulk menu update dan CSV import/export.
- Coupon/promo fixed/percent, min purchase, max discount, date, usage limit, per-user limit.
- Operating hours per hari + auto open/close scheduler.
- Pickup slots + capacity/booked count.
- Geolocation/distance, near me, Google Maps link.
- Restaurant/menu image upload + storage public.
- Seller analytics: revenue, rating, cancellation, best seller, processing time.
- Admin KPI, user management, suspend/unsuspend, restaurant suspend/unsuspend.
- Category management.
- Review report/moderation.
- Admin audit log.
- Chat advanced: attachment, reply, edit/delete, typing, read receipt, rate limit.
- Chat real-time Laravel Reverb/WebSocket private channel.
- Polling tetap sebagai fallback.
- Database notifications + email preferences.
- Browser notification permission saat halaman terbuka.
- Web Push/VAPID package, push subscription table/controller, service worker push listener, VAPID local keys.
- Security headers/CSP.
- Webhook idempotency table.
- Queue database after_commit.
- Database backup command.
- Mobile navbar, skip link, focus visible, reduced motion.
- SEO meta/Open Graph/sitemap.
- PWA manifest/service worker.
- Privacy/terms/help.
- Account export/delete.
- Search history/recommendations/reorder.
- Price/open filters/sorting.

## Yang harus Kiro periksa dan selesaikan

### 1. Actual server push/VAPID

Status saat ini:

- `minishlink/web-push` sudah terpasang.
- `push_subscriptions` migration sudah dibuat.
- `PushSubscriptionController` sudah dibuat.
- `WebPushChannel` sudah dibuat.
- `OrderNotification` sudah punya `webpush` channel.
- Service worker sudah punya `push` dan `notificationclick`.
- VAPID local keys sudah digenerate di `.env`.
- Browser subscription endpoint sudah ada.

Periksa:

- Apakah `WebPushChannel` benar-benar mengirim payload ke semua subscription.
- Apakah expired/gone subscription (404/410) dihapus.
- Apakah VAPID subject/public/private valid.
- Apakah `browser_enabled` preference benar-benar mengontrol webpush.
- Apakah `via()` tidak mengirim webpush jika subscription tidak ada.
- Apakah queued notification tetap mengirim webpush.
- Apakah browser subscription endpoint menyimpan endpoint/public key/auth token dengan aman.
- Apakah browser subscription berfungsi di Chrome/Edge lokal HTTPS/localhost.
- Apakah service worker push listener menerima payload JSON.
- Apakah notificationclick membuka URL yang benar.
- Apakah unsubscribe/disable browser push tersedia.
- Tambahkan test untuk:
  - subscription store/delete
  - public key endpoint
  - `toWebPush()` payload
  - channel sends to subscription (gunakan fake/mock WebPush jika memungkinkan)
  - expired subscription deletion

Catatan:

- Actual server push saat aplikasi ditutup membutuhkan browser subscription tetap aktif.
- Jangan expose VAPID private key ke frontend.
- Jangan commit VAPID private key.
- Production harus menggunakan VAPID keys berbeda dari local.

### 2. Reverb production verification

Status saat ini:

- Laravel Reverb terpasang.
- Broadcasting config `reverb`.
- Private channel `order.{orderNumber}`.
- Channel authorization buyer pemilik pesanan atau pemilik restoran.
- Event `ChatMessageSent` broadcast.
- Echo browser subscribe private channel.
- Polling tetap fallback.

Periksa:

- Reverb config local/production.
- `BROADCAST_CONNECTION=reverb`.
- `REVERB_APP_ID`, key, secret, host, port, scheme.
- `VITE_REVERB_*`.
- `broadcasting/auth` authorization.
- Private channel authorization.
- Event `ChatMessageSent` payload.
- Browser Echo connection.
- Reverb server process production.
- WebSocket TLS/port production.
- Fallback polling tetap aman.
- Test channel authorization.
- Test event dispatch.
- Test browser real-time actual dengan dua browser/account.

### 3. Queue worker production

Status saat ini:

- Queue connection database.
- `after_commit=true`.
- `OrderNotification` implements `ShouldQueue`.
- Composer scripts `queue:work`, `queue:restart`, `schedule:work` sudah ditambahkan.
- Queue worker probe `--once --stop-when-empty` sudah pernah dijalankan.

Periksa:

- Composer script JSON valid.
- `composer validate`.
- `composer run queue:work -- --once --stop-when-empty`.
- Queue worker production process:
  - Windows/Laragon: scheduled task/NSSM/PM2/PowerShell process.
  - Linux: Supervisor/systemd.
- Retry/timeout.
- Failed jobs table/failed job handling.
- Queue worker restart after deploy.
- `queue:restart` after deploy.
- Notification queued after commit.
- WebPush queued channel.
- Email queued channel.
- Database channel queued.
- Queue worker logs.
- Queue backlog monitoring.

### 4. Scheduler production

Status saat ini:

- `routes/console.php` schedule:
  - `orders:expire-pending` every minute.
  - `restaurants:update-hours` every minute.
  - `database:backup` daily 02:00.
- `schedule:list` sudah pernah ditampilkan.

Periksa:

- Production cron `* * * * * php artisan schedule:run`.
- Windows Task Scheduler/Laragon equivalent.
- `schedule:work` local.
- Timezone.
- Overlap prevention.
- Backup command actual MySQL dump.
- Backup restore test.
- Backup retention.
- Backup file permission.
- Scheduled task logs.
- `database:backup` actual command with mysqldump path.

### 5. Deployment checklist

Buat checklist deployment production, tetapi jangan buat markdown kecuali user meminta. Untuk Kiro, checklist dapat dibuat sebagai artifact/command final. Yang perlu dicek:

- PHP 8.3.
- Composer install `--no-dev --optimize-autoloader`.
- npm build.
- `APP_ENV=production`.
- `APP_DEBUG=false`.
- `APP_KEY`.
- `APP_URL`.
- HTTPS.
- database production.
- queue connection database/redis.
- queue worker process.
- scheduler cron.
- Reverb server process.
- Reverb TLS/port.
- VAPID public/private keys production.
- Midtrans production keys.
- storage link.
- public/storage permissions.
- backup.
- log rotation.
- error monitoring.
- cache config.
- session secure.
- CSRF.
- CSP.
- queue failed jobs.
- health check `/up`.
- rollback procedure.

### 6. External monitoring/error tracking

Belum ada Sentry/GlitchTip.

Periksa:

- Add Sentry or GlitchTip package.
- Production DSN environment.
- Exception reporting.
- Queue failure reporting.
- WebPush failure reporting.
- Reverb failure reporting.
- Log channel.
- Alert.
- Jangan commit DSN/credential.

### 7. Account deletion/anonymization

Status saat ini:

- Account delete menghapus user.
- Order snapshot masih menyimpan buyer name/email.
- Chat/review mungkin tetap tersimpan.

Periksa:

- Full account deletion policy.
- Anonymize order buyer_name/buyer_email.
- Anonymize chat sender? Chat sender relation cascade currently.
- Review user relation.
- Favorite data.
- Notification data.
- Audit log.
- Legal retention.
- Export account JSON.
- Delete account confirmation.
- Password confirmation.
- Data purge/anonymization test.

### 8. Transaction report/export

Admin KPI sudah ada. Belum ada:

- monthly/yearly revenue report.
- CSV/PDF transaction export.
- filter date/status/payment.
- refund report.
- cancellation report.
- restaurant report.
- admin dashboard chart.

### 9. Complaint/support ticket

Help center statis sudah ada. Belum ada:

- support ticket table.
- complaint category.
- user submit complaint.
- admin assign/respond.
- ticket status.
- attachment.
- notification.
- audit.

### 10. Full accessibility audit

Sudah ada:

- skip link.
- focus visible.
- reduced motion.
- sebagian ARIA.

Belum:

- keyboard navigation full.
- contrast audit.
- screen reader.
- focus trap dialog.
- form error accessibility.
- all buttons/links labels.
- mobile menu ARIA.
- chat dialog.
- notification permission.
- automated accessibility test.

### 11. Robust offline PWA

Status saat ini:

- manifest.
- service worker basic.
- push listener.
- fetch network-first fallback caches.match.

Belum:

- offline catalog.
- offline cart.
- offline fallback page.
- cache strategy.
- update/skipWaiting flow.
- install prompt.
- app icon.
- service worker tests.
- actual offline test.

### 12. Full chat moderation

Chat advanced sudah ada. Belum:

- report chat message.
- block user.
- spam/rate limit stronger.
- profanity moderation.
- admin chat moderation.
- attachment malware scan.
- attachment size/mime validation stronger.

### 13. Nice-to-have yang masih tersisa

- Printer/order ticket.
- Sound/desktop alert pesanan baru.
- Estimated queue.
- Interactive embedded map/pin.
- Personalized recommendation.
- Recently viewed UI.
- Rating filter UI.
- Role change user management.
- Loading/skeleton.
- Consistent empty states.
- Full chat real-time actual browser test.
- Full PWA offline.

## Prioritas Kiro

Urutkan kerja sebagai berikut:

1. Verifikasi VAPID/server push actual browser.
2. Verifikasi Reverb actual browser two-account.
3. Queue worker/scheduler production process.
4. Deployment checklist.
5. External monitoring.
6. Backup restore/test.
7. Account anonymization/delete.
8. Transaction report/export.
9. Complaint/support ticket.
10. Accessibility audit.
11. PWA offline.
12. Nice-to-have.

## Verifikasi wajib

Setelah perubahan:

```powershell
php artisan test --compact
vendor/bin/pint --dirty --format agent
npm run build
php artisan migrate:status
php artisan route:list --except-vendor
php artisan schedule:list
php artisan queue:work --once --stop-when-empty
composer validate --no-check-publish
```

Jika browser test diperlukan, gunakan Playwright jika tersedia atau jelaskan bahwa real-browser test belum dapat dijalankan.

## Output akhir

Berikan:

- file yang diubah
- fitur yang selesai
- bug yang diperbaiki
- test/build result
- item yang belum dapat diselesaikan karena credential/service external
- command untuk menjalankan:
  - Reverb
  - queue worker
  - scheduler
  - app
- production checklist singkat
