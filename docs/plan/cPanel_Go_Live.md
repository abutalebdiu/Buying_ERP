# cPanel-এ Buying ERP চালু করার নির্দেশনা

এই নির্দেশনা শেয়ার্ড হোস্টিং (cPanel) সার্ভারের জন্য। প্রতিটা ধাপ শেষে সফটওয়্যারের **System Health** পাতা (Administration > System Health) বা সার্ভারে `php artisan erp:go-live-check` চালিয়ে দেখে নিন। লাল "ঠিক করতে হবে" লেখা কিছু থাকলে চালু করবেন না।

## ১. আগে যা লাগবে

| জিনিস | কেমন হতে হবে |
|---|---|
| PHP | ৮.৫ বা নতুন (প্রজেক্ট `composer.json`-এ `^8.5` চায়; ৮.২–৮.৪-এ চলবে না) |
| ডাটাবেস | MySQL ৮ বা MariaDB ১০.৪+ |
| SSL | ডোমেইনে https চালু (cPanel > SSL/TLS Status > AutoSSL)। মোবাইল অ্যাপ, ক্যামেরা আর পোর্টালের জন্য https লাগবেই। |
| Terminal | cPanel > Terminal বা SSH। না থাকলে হোস্টকে বলে চালু করিয়ে নিন। |
| Composer | Terminal-এ `composer -V` চালিয়ে দেখুন। না থাকলে নিজের কম্পিউটারে `composer install --no-dev` করে `vendor` ফোল্ডার zip করে আপলোড করুন। |

## ২. ডাটাবেস

1. cPanel > **MySQL Databases**: নতুন ডাটাবেস ও ইউজার বানান, ইউজারকে ডাটাবেসে **ALL PRIVILEGES** দিন।
2. **নতুন সার্ভার হলে:** phpMyAdmin খুলে `database/DB/buying_erp_fresh.sql` ইমপোর্ট করুন (শুধু সেটআপের ডাটা আছে)।
3. **পুরনো সফটওয়্যার আগে থেকে চলছে এমন সার্ভার হলে:** কিছু করার আগে phpMyAdmin > Export দিয়ে পুরো ডাটাবেসের ব্যাকআপ নিন এবং নিজের কম্পিউটারে রাখুন।

## ৩. কোড রাখা

1. কোড রাখুন `public_html`-এর **বাইরে**, যেমন `/home/USER/buying_erp`।
   - cPanel > **Git Version Control** দিয়ে রিপো ক্লোন করা যায় (রিপো private হলে deploy key লাগে), অথবা zip আপলোড করে File Manager-এ Extract করুন।
2. Terminal-এ:
   ```
   cd /home/USER/buying_erp
   composer install --no-dev --optimize-autoloader
   ```
3. ডোমেইনের **document root** দিন `/home/USER/buying_erp/public` (cPanel > Domains > Manage)।
   - document root বদলানো না গেলে কোড `public_html`-এ রাখলেও চলে, কারণ রুটের `.htaccess` সব অনুরোধ `public` ফোল্ডারে পাঠায়। তবে প্রথম পথটাই বেশি নিরাপদ।
   - দুটো `.htaccess`-এ (রুট ও `public`) `tetramns.com`-কে https-এ পাঠানোর লাইন আছে। অন্য ডোমেইন হলে ওই লাইনগুলোয় নিজের ডোমেইন বসান।

## ৪. `.env` ফাইল

প্রজেক্টের মূল ফোল্ডারে `.env` বানান (File Manager > New File)। কমপক্ষে এগুলো দিন:

```
APP_NAME="Buying ERP"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-domain.com
APP_TIMEZONE=Asia/Dhaka

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=cpaneluser_dbname
DB_USERNAME=cpaneluser_dbuser
DB_PASSWORD=ডাটাবেস_ইউজারের_পাসওয়ার্ড

MAIL_MAILER=smtp
MAIL_HOST=mail.your-domain.com
MAIL_PORT=465
MAIL_ENCRYPTION=ssl
MAIL_USERNAME=erp@your-domain.com
MAIL_PASSWORD=ইমেইল_অ্যাকাউন্টের_পাসওয়ার্ড
MAIL_FROM_ADDRESS=erp@your-domain.com

QUEUE_CONNECTION=sync
SESSION_DRIVER=file
CACHE_DRIVER=file
```

তারপর Terminal-এ **একবারই** চালান: `php artisan key:generate`। পরে এই কী বদলালে সেভ করা গোপন তথ্য (যেমন ব্যাকআপ সার্ভারের পাসওয়ার্ড, দুই-ধাপ লগইনের কী) আর খোলা যাবে না।

`.env` কখনও গিটে বা কাউকে পাঠাবেন না। `APP_DEBUG=true` রাখলে ভুলের পাতায় যে কেউ পাসওয়ার্ড দেখতে পায়।

## ৫. PHP সেটিং

cPanel > **Select PHP Version** (বা MultiPHP Manager): PHP ৮.৫ বেছে নিন। Extensions-এ এগুলোতে টিক দিন:

`ctype, curl, dom, fileinfo, gd, iconv, json, mbstring, openssl, pdo_mysql, tokenizer, xml, xmlwriter, zip, zlib`

cPanel > **MultiPHP INI Editor**:

| সেটিং | মান | কেন |
|---|---|---|
| upload_max_filesize | 10M | ছবি ও স্ক্যান করা কাগজ |
| post_max_size | 12M | একসাথে কয়েকটা ছবি |
| memory_limit | 256M | বড় PDF ও Excel রিপোর্ট |
| max_execution_time | 120 | ব্যাকআপ ও লম্বা রিপোর্ট |

## ৬. কমান্ডগুলো (Terminal-এ, প্রজেক্ট ফোল্ডারে)

```
php artisan migrate --force
php artisan permission:sync
php artisan erp:create-admin
php artisan optimize:clear
php artisan view:clear
```

- `erp:create-admin` শুধু প্রথমবার, যদি কোনো অ্যাডমিন না থাকে।
- পাবলিক ওয়েবসাইটের শুরুর লেখা বসাতে একবার: `php artisan erp:export-site` (আগের লেখার ব্যাকআপ `storage/app`-এ রাখে)।
- ফোল্ডারে লেখার অনুমতি: `storage`, `bootstrap/cache` ও `public/uploads` ফোল্ডার 755 (হোস্ট চাইলে 775)।

## ৭. ক্রন (Cron) লাইন

cPanel > **Cron Jobs** > Common Settings: *Once Per Minute*। Command:

```
cd /home/USER/buying_erp && php artisan schedule:run >> /dev/null 2>&1
```

`php` না চিনলে পুরো পথ দিন, যেমন `/usr/local/bin/php` বা `/opt/cpanel/ea-php82/root/usr/bin/php`।

এই একটা লাইনেই চলে: রাতের ব্যাকআপ ও অন্য সার্ভারে কপি, রিপোর্ট ইমেইল, আর System Health-এর "ক্রন লাইন" চেক। লাইন দেওয়ার ২–৩ মিনিট পরে System Health-এ "ক্রন লাইন" সবুজ হবে।

## ৮. চালুর পরে

1. **System Health** পাতা খুলে সব লাল ঠিক করুন। হলুদগুলো দেখে নিন।
2. **Backups** পাতা: Back Up Now চাপুন। Copy Elsewhere-এ FTP/FTPS বা S3 দিন এবং Test Connection চাপুন। শুধু এই সার্ভারে থাকা ব্যাকআপ সার্ভার নষ্ট হলে হারিয়ে যায়।
3. **General Setting**: কোম্পানির নাম, ঠিকানা, ফোন, REX নম্বর। এগুলো সব প্রিন্ট ও রিপোর্টে যায়।
4. **পোর্টাল:** পার্টির পাতায় (বায়ার বা ফ্যাক্টরি) Portal Access কার্ডে পাসওয়ার্ড দিয়ে চালু করুন। পার্টির ইমেইল বা মোবাইলই তার ইউজার নেম। সাইন-ইন পাতার ঠিকানা কার্ডেই দেখায়।
5. **মোবাইলে অ্যাপ:** ফোনের Chrome-এ `https://your-domain.com/admin/on-floor` খুলে মেনু > *Add to Home screen*। QC ও প্রোডাকশনের বড় বোতামের পাতা খুলবে। (https ছাড়া এটা আসে না।)

## ৯. পরে আপডেট দেওয়া

```
cd /home/USER/buying_erp
git pull
composer install --no-dev --optimize-autoloader   (composer.lock বদলালে)
php artisan migrate --force
php artisan optimize:clear
php artisan view:clear
```

আপডেটের আগে Backups পাতা থেকে একটা ব্যাকআপ নিয়ে নিন।

## ১০. নিরাপত্তা মনে রাখার কথা

- GitHub রিপো private রাখুন।
- `.env`, `vendor`, `storage` কখনও ওয়েবে খোলা যাবে না (document root `public` হলে এমনিতেই যায় না)।
- Security Desk-এ পাসওয়ার্ডের নিয়ম, অলস থাকলে সাইন-আউট আর অ্যাডমিনদের জন্য দুই-ধাপ লগইন চালু করুন।
