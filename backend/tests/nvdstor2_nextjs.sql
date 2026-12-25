-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Jun 15, 2025 at 06:12 AM
-- Server version: 8.0.41-cll-lve
-- PHP Version: 8.3.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `nvdstor2_nextjs`
--

-- --------------------------------------------------------

--
-- Table structure for table `blogs`
--

CREATE TABLE `blogs` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `views` bigint UNSIGNED NOT NULL DEFAULT '0',
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `blogs`
--

INSERT INTO `blogs` (`id`, `title`, `slug`, `image`, `content`, `views`, `published_at`, `created_at`, `updated_at`) VALUES
(1, ' NVDSTORE INDONESIA: Layanan Top Up Game & Voucher Terlengkap, Cepat, dan Aman 24 Jam Nonstop!', 'nvdstore-indonesia-layanan-top-up-game-voucher-terlengkap-cepat-dan-aman-24-jam-nonstop', 'blogs/01JXB0WPD4FHZSYTVJSA8EDH6R.jpg', '<h2>🎮 NVDSTORE INDONESIA: Layanan Top Up Game &amp; Voucher Terlengkap, Cepat, dan Aman 24 Jam Nonstop!</h2><p>Halo, para gamer dan pejuang diskon digital! 🚀 Kalau kamu lagi cari tempat top up game yang <strong>cepat</strong>, <strong>aman</strong>, dan pastinya <strong>nggak bikin ribet</strong>, kenalin nih: <strong>NVDSTORE INDONESIA</strong> — tempatnya para gamers sejati buat isi ulang saldo game dan beli voucher digital tanpa drama!</p><h3>Kenapa Harus NVDSTORE INDONESIA?</h3><p>Di tengah lautan penyedia layanan top up game, <strong>NVDSTORE INDONESIA</strong> hadir dengan segudang keunggulan yang bikin kamu langsung jatuh hati. Nggak percaya? Nih dia alasannya:</p><p><strong><br>1. 💥 Proses Cepat, Anti Lama-Lama!<br></strong><br></p><p>Nggak ada yang lebih nyebelin dari nungguin saldo masuk padahal mabar udah tinggal mulai. Di NVDSTORE, semua transaksi diproses super cepat! Tinggal klik-klik, bayar, dan saldo langsung masuk. Gas main, nggak pakai delay!</p><p><strong><br>2. 🔐 Aman &amp; Terpercaya<br></strong><br></p><p>Gak perlu khawatir soal keamanan. Semua transaksi di NVDSTORE dilakukan dengan sistem yang terjamin dan terpercaya. Kami pastikan data kamu tetap aman dan transaksi kamu lancar tanpa kendala.</p><p><strong><br>3. 🕒 Buka 24 Jam Full Tanpa Libur<br></strong><br></p><p>Kapan pun kamu butuh top up, <strong>NVDSTORE selalu online!</strong> Mau tengah malam, pagi buta, atau pas jam istirahat kerja — tinggal buka situsnya dan langsung transaksi. No need tunggu jam operasional!</p><p><strong><br>4. 🎯 Pilihan Game &amp; Voucher Terlengkap<br></strong><br></p><p>Dari game populer kayak:</p><ul><li>Mobile Legends</li><li>Free Fire</li><li>PUBG Mobile</li><li>Genshin Impact</li><li>Valorant</li><li>CODM ... sampai voucher digital seperti:</li><li>Google Play</li><li>iTunes</li><li>Garena Shell</li><li>Steam Wallet</li><li>Netflix</li><li>dan banyak lagi!</li></ul><p>Semuanya ada di satu tempat, lengkap banget dan selalu update!</p><p><strong><br>5. 💳 Channel Pembayaran Terlengkap di Indonesia<br></strong><br></p><p>Bebas pilih cara bayar favorit kamu! Bisa lewat:</p><ul><li>E-Wallet (Dana, OVO, GoPay, ShopeePay)</li><li>Transfer Bank (BCA, BRI, Mandiri, dll)</li><li>QRIS</li><li>Pulsa potong operator*</li><li>Dan metode lainnya yang friendly banget buat semua kalangan.</li></ul><p>(*syarat &amp; ketentuan berlaku)</p><h3>🌟 Yang Bikin NVDSTORE Lebih Spesial…</h3><p>Kami bukan cuma sekadar platform top up biasa. <strong>NVDSTORE</strong> dibangun dengan visi untuk jadi <strong>partner gaming terbaik</strong> bagi para player di seluruh Indonesia. Di balik sistem yang canggih, ada tim support yang siap bantu 24/7. Ada juga update promo, event, hingga fitur reward buat pelanggan setia. Jadi, makin sering top up, makin banyak keuntungan yang bisa kamu dapetin!</p><h2>Cara Top Up di NVDSTORE INDONESIA</h2><p>Gampang banget, cuma 3 langkah:</p><ol><li><strong>Pilih game atau voucher yang kamu mau</strong></li><li><strong>Masukkan data akun dan nominal</strong></li><li><strong>Pilih metode pembayaran &amp; lakukan transaksi</strong></li></ol><p>Selesai deh! Cuma butuh hitungan detik!</p><h3>Yuk, Langsung Coba Sekarang!</h3><p>Udah nggak zaman top up ribet dan mahal. Yuk pindah ke layanan yang <strong>cepat, aman, lengkap, dan responsif</strong> — langsung ke: 🔗 <a href=\"https://nvdstore.com/\">https://nvdstore.com</a></p><p>Ikuti juga akun media sosial kami buat info promo dan giveaway seru tiap minggunya! 📱 IG: @nvdstoreid 📩 WA CS: +62 822-7711-3307</p><h2>🚀 NVDSTORE INDONESIA — Top Up Game &amp; Voucher Tanpa Ribet, Tanpa Nunggu, Tanpa Was-was!</h2><p>Main game lebih seru bareng NVDSTORE, karena misi kita cuma satu: <strong>bikin pengalaman gaming kamu lebih nyaman, cepat, dan hemat!</strong></p><p><br></p>', 5, '2025-06-09 18:57:45', '2025-06-09 18:57:50', '2025-06-14 11:54:30');

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `title`, `sort`, `created_at`, `updated_at`) VALUES
(1, 'Mobile Game', 1, '2025-06-08 19:32:45', '2025-06-08 19:32:45'),
(2, 'PC Game', 2, '2025-06-09 19:02:17', '2025-06-09 19:02:17');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `games`
--

CREATE TABLE `games` (
  `id` bigint UNSIGNED NOT NULL,
  `image` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `banner` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `developers` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `brand` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `populer` tinyint(1) NOT NULL DEFAULT '0',
  `sort` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `games`
--

INSERT INTO `games` (`id`, `image`, `banner`, `title`, `developers`, `brand`, `category_id`, `slug`, `description`, `status`, `populer`, `sort`, `created_at`, `updated_at`) VALUES
(1, 'game/image/01JXAG7CSD4EJT6Y50844JWE6G.webp', 'game/banner/01JXAG7CSHC8WQJSCF60CH5NFB.webp', 'Mobile Legends', 'Moonton', 'MOBILE LEGENDS', '1', 'mobile-legends', '<pre><ol><li>Masukkan ID &amp; Server.</li><li>Pilih Nominal Item.</li><li>Pilih Metode Pembayaran.</li><li>Masukkan Nomor WhatsApp Kamu.</li><li>Masukkan Kode Promo Jika Ada.</li><li>Klik Lakukan Pembayaran &amp; Selesaikan Pembayaranmu.</li><li>Item Akan Masuk Otomatis Di Akun Kamu.&nbsp;</li></ol><br><br></pre>', 1, 1, 1, '2025-06-09 14:06:35', '2025-06-09 18:44:20'),
(2, 'game/image/01JXQQ46HZKJ965MX6SKGB6C8E.webp', 'game/banner/01JXQQ46J1G7J1DHCEY3S6GDF2.webp', 'Free Fire', 'Garena', 'FREE FIRE', '1', 'free-fire', '<ol><li>Masukkan ID .</li><li>Pilih Nominal Item.</li><li>Pilih Metode Pembayaran.</li><li>Masukkan Nomor WhatsApp Kamu.</li><li>Masukkan Kode Promo Jika Ada.</li><li>Klik Lakukan Pembayaran &amp; Selesaikan Pembayaranmu.</li><li>Item Akan Masuk Otomatis Di Akun Kamu.</li></ol><p><br></p>', 1, 1, 2, '2025-06-14 17:17:18', '2025-06-14 17:17:18');

-- --------------------------------------------------------

--
-- Table structure for table `game_accounts`
--

CREATE TABLE `game_accounts` (
  `id` bigint UNSIGNED NOT NULL,
  `code_account` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_recovery` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_recovery` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `link_webmail` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `descriptions` text COLLATE utf8mb4_unicode_ci,
  `stok` int NOT NULL DEFAULT '0',
  `status` enum('available','sold','inactive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `game_configurations`
--

CREATE TABLE `game_configurations` (
  `id` bigint UNSIGNED NOT NULL,
  `game_name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `required_inputs` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `input_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `guide_text` text COLLATE utf8mb4_unicode_ci,
  `guide_image` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `code_validation_nickname` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status_validation_nickname` enum('yes','no') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'no',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ;

--
-- Dumping data for table `game_configurations`
--

INSERT INTO `game_configurations` (`id`, `game_name`, `required_inputs`, `input_fields`, `options`, `guide_text`, `guide_image`, `code_validation_nickname`, `status_validation_nickname`, `created_at`, `updated_at`) VALUES
(1, 'Mobile Legends', '[\"id\",\"server\"]', '[{\"name\":\"id\",\"label\":\"ID\",\"placeholder\":\"Masukan ID\",\"type\":\"number\"},{\"name\":\"server\",\"label\":\"Server\",\"placeholder\":\"Masukan Server\",\"type\":\"text\"}]', '[]', 'Contoh: 123455789 (12345) maka ID = 123456789 dan Server = 12345', NULL, 'ml', 'yes', '2025-06-09 18:53:01', '2025-06-09 18:53:01');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2025_04_02_132202_create_cache_locks_table', 1),
(2, '2025_04_02_132202_create_cache_table', 1),
(3, '2025_04_02_132202_create_categories_table', 1),
(4, '2025_04_02_132202_create_failed_jobs_table', 1),
(5, '2025_04_02_132202_create_game_configurations_table', 1),
(6, '2025_04_02_132202_create_games_table', 1),
(7, '2025_04_02_132202_create_job_batches_table', 1),
(8, '2025_04_02_132202_create_jobs_table', 1),
(9, '2025_04_02_132202_create_orders_table', 1),
(10, '2025_04_02_132202_create_password_reset_tokens_table', 1),
(11, '2025_04_02_132202_create_payment_methods_table', 1),
(12, '2025_04_02_132202_create_personal_access_tokens_table', 1),
(13, '2025_04_02_132202_create_product_logos_table', 1),
(14, '2025_04_02_132202_create_products_table', 1),
(15, '2025_04_02_132202_create_profits_table', 1),
(16, '2025_04_02_132202_create_sessions_table', 1),
(17, '2025_04_02_132202_create_settings_table', 1),
(18, '2025_04_02_132202_create_sliders_table', 1),
(19, '2025_04_02_132202_create_users_table', 1),
(20, '2025_04_11_100358_create_promos_table', 1),
(21, '2025_04_11_121807_create_blogs_table', 1),
(22, '2025_04_11_200557_create_product_promotions_table', 1),
(23, '2025_04_18_005516_add_provider_to_payment_methods_table', 1),
(24, '2025_04_23_000356_change_fee_percent_type_in_payment_methods_table', 1),
(25, '2025_04_28_193745_create_game_accounts_table', 1),
(26, '2025_04_28_205529_add_type_to_orders_table', 1),
(27, '2025_04_28_212016_add_type_transaction_to_product_table', 1),
(28, '2025_04_28_224425_change_images_nullable_on_products_table', 1),
(29, '2025_04_30_112413_add_category_to_products_table', 1),
(30, '2025_04_30_113806_create_product_categories_table', 1),
(31, '2025_04_30_125816_make_title_nullable_on_product_categories_table', 1),
(32, '2025_05_10_212134_make_images_nullable_on_payment_methods_table', 1),
(33, '2025_05_12_074810_add_input_fields_to_game_configurations_table', 1),
(34, '2025_05_12_103705_change_payment_code_to_text_in_orders_table', 1),
(35, '2025_05_17_030244_add_profit_gold_and_platinum_to_profits_table', 1),
(36, '2025_05_17_031024_add_profit_and_selling_price_tiers_to_products_table', 1),
(37, '2025_05_17_145551_add_logo_to_product_categories_table', 1),
(38, '2025_05_23_182920_add_provider_to_products_table', 1);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint UNSIGNED NOT NULL,
  `order_id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `games` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `product` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('Umum','Akun') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Umum',
  `code_product` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_games` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `server_games` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nickname` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `whatsapp` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code_voucher` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` bigint NOT NULL,
  `discount_price` bigint DEFAULT NULL,
  `profit` bigint NOT NULL,
  `fee` bigint DEFAULT NULL,
  `total_price` bigint NOT NULL,
  `payment_name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_code` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `expired_time` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_status` enum('UNPAID','PAID','EXPIRED','FAILED') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'UNPAID',
  `payment_instructions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `buy_status` enum('Pending','Proses','Sukses','Batal','Gagal','Unknown') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Pending',
  `serial_number` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `df_message` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` bigint UNSIGNED NOT NULL,
  `images` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `group` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fee` bigint UNSIGNED NOT NULL DEFAULT '0',
  `fee_percent` decimal(5,2) NOT NULL,
  `minimum_amount` bigint UNSIGNED NOT NULL,
  `maximum_amount` bigint UNSIGNED NOT NULL,
  `provider` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `images`, `name`, `code`, `group`, `type`, `fee`, `fee_percent`, `minimum_amount`, `maximum_amount`, `provider`, `status`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Permata Virtual Account', 'PERMATAVA', 'Virtual Account', 'direct', 4250, 0.00, 10000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(2, NULL, 'BNI Virtual Account', 'BNIVA', 'Virtual Account', 'direct', 4250, 0.00, 10000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(3, NULL, 'BRI Virtual Account', 'BRIVA', 'Virtual Account', 'direct', 4250, 0.00, 10000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(4, NULL, 'Mandiri Virtual Account', 'MANDIRIVA', 'Virtual Account', 'direct', 4250, 0.00, 10000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(5, NULL, 'BCA Virtual Account', 'BCAVA', 'Virtual Account', 'direct', 5500, 0.00, 10000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(6, NULL, 'Muamalat Virtual Account', 'MUAMALATVA', 'Virtual Account', 'direct', 4250, 0.00, 10000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(7, NULL, 'CIMB Niaga Virtual Account', 'CIMBVA', 'Virtual Account', 'direct', 4250, 0.00, 10000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(8, NULL, 'Alfamart', 'ALFAMART', 'Convenience Store', 'direct', 3500, 0.00, 10000, 2500000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(9, NULL, 'Indomaret', 'INDOMARET', 'Convenience Store', 'direct', 3500, 0.00, 10000, 2500000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(10, NULL, 'Alfamidi', 'ALFAMIDI', 'Convenience Store', 'direct', 3500, 0.00, 5000, 2500000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(11, NULL, 'OVO', 'OVO', 'E-Wallet', 'redirect', 0, 3.00, 1000, 10000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(12, NULL, 'QRIS by ShopeePay', 'QRIS', 'E-Wallet', 'direct', 750, 0.70, 1000, 5000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 19:52:21'),
(13, 'payment/01JXR0RJRGW01QKXP1D47FC974.webp', 'QRIS', 'QRIS2', 'QRIS', 'direct', 750, 0.70, 1000, 5000000, 'tripay', 1, '2025-06-14 19:52:21', '2025-06-14 20:05:43');

-- --------------------------------------------------------

--
-- Table structure for table `personal_access_tokens`
--

CREATE TABLE `personal_access_tokens` (
  `id` bigint UNSIGNED NOT NULL,
  `tokenable_type` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint UNSIGNED NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint UNSIGNED NOT NULL,
  `code` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `images` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `brand` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `seller_price` bigint NOT NULL,
  `profit` bigint NOT NULL,
  `profit_gold` bigint DEFAULT NULL,
  `profit_platinum` bigint DEFAULT NULL,
  `selling_price` bigint NOT NULL,
  `selling_price_gold` bigint DEFAULT NULL,
  `selling_price_platinum` bigint DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `type_transaction` enum('otomatis','manual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'otomatis',
  `provider` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `code`, `images`, `title`, `brand`, `type`, `category`, `seller_price`, `profit`, `profit_gold`, `profit_platinum`, `selling_price`, `selling_price_gold`, `selling_price_platinum`, `description`, `type_transaction`, `provider`, `status`, `created_at`, `updated_at`) VALUES
(1, '1050DMGLO', NULL, 'Mobile Legends 1.050 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 203965, 10198, 4079, 2040, 214163, 208044, 206005, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(2, '1050DMMLBR', NULL, 'Mobile Legends 1.050 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 184343, 9217, 3687, 1843, 193560, 188030, 186186, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(3, '112DMPH', NULL, 'Mobile Legends 112 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 27358, 1368, 547, 274, 28726, 27905, 27632, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(4, '1135DMMLBR', NULL, 'Mobile Legends 1.135 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 197149, 9857, 3943, 1971, 207006, 201092, 199120, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(5, '1163DMPH', NULL, 'Mobile Legends 1.163 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 242287, 12114, 4846, 2423, 254401, 247133, 244710, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(6, '11DMPH', NULL, 'Mobile Legends 11 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 2738, 137, 55, 27, 2875, 2793, 2765, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(7, '1220DMGLO', NULL, 'Mobile Legends 1.220 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 237985, 11899, 4760, 2380, 249884, 242745, 240365, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(8, '1220DMMLBR', NULL, 'Mobile Legends 1.220 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 215061, 10753, 4301, 2151, 225814, 219362, 217212, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(9, '12976DMGLO', NULL, 'Mobile Legends 12.976 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 2377947, 118897, 47559, 23779, 2496844, 2425506, 2401726, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(10, '12BCC', NULL, '12 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 30115, 1506, 602, 301, 31621, 30717, 30416, '12+2 BCC. bonus dapat berubah. Masukkan ID dan Server.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(11, '1346DMMLBR', NULL, 'Mobile Legends 1.346 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 230558, 11528, 4611, 2306, 242086, 235169, 232864, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(12, '1412DMGLO', NULL, 'Mobile Legends 1.412 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 271945, 13597, 5439, 2719, 285542, 277384, 274664, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(13, '1412DMMLBR', NULL, 'Mobile Legends 1.412 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 245781, 12289, 4916, 2458, 258070, 250697, 248239, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(14, '145BCC', NULL, '145 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 286092, 14305, 5722, 2861, 300397, 291814, 288953, '145 Big Cat Coins', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(15, '14820DMGLO', NULL, 'Mobile Legends 14.820 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 2719184, 135959, 54384, 27192, 2855143, 2773568, 2746376, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(16, '150P15DMGLO', NULL, 'Mobile Legends First Top Up 150+15 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 32877, 1644, 658, 329, 34521, 33535, 33206, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(17, '150P15DMMLBR', NULL, 'Mobile Legends First Top Up 150+15 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 29499, 1475, 590, 295, 30974, 30089, 29794, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(18, '150P15DMPH', NULL, 'Mobile Legends First Top Up 150+15 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 36950, 1848, 739, 370, 38798, 37689, 37320, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(19, '1580Bonds', NULL, 'Arena Breakout 1.580 Bonds', 'Arena Breakout', 'Umum', 'Top Up', 338665, 16933, 6773, 3387, 355598, 345438, 342052, '1580 Bonds + 110 Bonus, bonus dapat berubah sewaktu2. Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(20, '1669DMGLO', NULL, 'Mobile Legends 1.669 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 322945, 16147, 6459, 3229, 339092, 329404, 326174, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(21, '1669DMMLBR', NULL, 'Mobile Legends 1.669 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 291722, 14586, 5834, 2917, 306308, 297556, 294639, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(22, '172DMGLO', NULL, 'Mobile Legends 172 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 34015, 1701, 680, 340, 35716, 34695, 34355, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(23, '172DMMLBR', NULL, 'Mobile Legends 172 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 30352, 1518, 607, 304, 31870, 30959, 30656, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(24, '1825DMMLBR', NULL, 'Mobile Legends 1.825 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 307356, 15368, 6147, 3074, 322724, 313503, 310430, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(25, '18576DMGLO', NULL, 'Mobile Legends 18.576 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 3399005, 169950, 67980, 33990, 3568955, 3466985, 3432995, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(26, '1926DMMLBR', NULL, 'Mobile Legends 1.926 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 337939, 16897, 6759, 3379, 354836, 344698, 341318, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(27, '2014DMMLBR', NULL, 'Mobile Legends 2.014 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 353300, 17665, 7066, 3533, 370965, 360366, 356833, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(28, '2195DMGLO', NULL, 'Mobile Legends 2.195 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 406684, 20334, 8134, 4067, 427018, 414818, 410751, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(29, '2195DMMLBR', NULL, 'Mobile Legends 2.195 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 368794, 18440, 7376, 3688, 387234, 376170, 372482, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(30, '223DMPH', NULL, 'Mobile Legends 223 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 54715, 2736, 1094, 547, 57451, 55809, 55262, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(31, '22DMPH', NULL, 'Mobile Legends 22 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 5472, 274, 109, 55, 5746, 5581, 5527, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(32, '2398DMPH', NULL, 'Mobile Legends 2.398 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 494843, 24742, 9897, 4948, 519585, 504740, 499791, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(33, '24BCC', NULL, '24 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 60230, 3012, 1205, 602, 63242, 61435, 60832, '24+4 BCC. bonus dapat berubah. Masukkan ID dan Server.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(34, '250P25DMGLO', NULL, 'Mobile Legends First Top Up 250+25 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 52732, 2637, 1055, 527, 55369, 53787, 53259, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(35, '250P25DMMLBR', NULL, 'Mobile Legends First Top Up 250+25 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 47989, 2399, 960, 480, 50388, 48949, 48469, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(36, '250P25DMPH', NULL, 'Mobile Legends First Top Up 250+25 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 61380, 3069, 1228, 614, 64449, 62608, 61994, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(37, '2539DMGLO', NULL, 'Mobile Legends 2.539 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 474664, 23733, 9493, 4747, 498397, 484157, 479411, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(38, '257DMGLO', NULL, 'Mobile Legends 257 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 51025, 2551, 1021, 510, 53576, 52046, 51535, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(39, '257DMMLBR', NULL, 'Mobile Legends 257 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 45391, 2270, 908, 454, 47661, 46299, 45845, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(40, '27864DMGLO', NULL, 'Mobile Legends 27.864 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 5098470, 254924, 101969, 50985, 5353394, 5200439, 5149455, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(41, '2901DMGLO', NULL, 'Mobile Legends 2.901 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 542644, 27132, 10853, 5426, 569776, 553497, 548070, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(42, '2901DMMLBR', NULL, 'Mobile Legends 2.901 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 491672, 24584, 9833, 4917, 516256, 501505, 496589, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(43, '310Bonds', NULL, 'Arena Breakout 310 Bonds', 'Arena Breakout', 'Umum', 'Top Up', 67753, 3388, 1355, 678, 71141, 69108, 68431, '310 Bonds + 25 Bonus, bonus dapat berubah sewaktu2. Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(44, '3200Bonds', NULL, 'Arena Breakout 3.200 Bonds', 'Arena Breakout', 'Umum', 'Top Up', 677305, 33865, 13546, 6773, 711170, 690851, 684078, '3200 Bonds + 200 Bonus, bonus dapat berubah sewaktu2. Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(45, '336DMPH', NULL, 'Mobile Legends 336 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 82073, 4104, 1641, 821, 86177, 83714, 82894, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:18'),
(46, '344DMGLO', NULL, 'Mobile Legends 344 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 68005, 3400, 1360, 680, 71405, 69365, 68685, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(47, '344DMMLBR', NULL, 'Mobile Legends 344 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 61465, 3073, 1229, 615, 64538, 62694, 62080, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(48, '3688DMGLO', NULL, 'Mobile Legends 3.688 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 678457, 33923, 13569, 6785, 712380, 692026, 685242, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(49, '3688DMMLBR', NULL, 'Mobile Legends 3.688 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 614687, 30734, 12294, 6147, 645421, 626981, 620834, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(50, '36BCC', NULL, '36 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 72500, 3625, 1450, 725, 76125, 73950, 73225, '36 Big Cat Coins', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(51, '373BCC', NULL, '373 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 722761, 36138, 14455, 7228, 758899, 737216, 729989, '373 Big Cat Coins', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(52, '3993BCC', NULL, '3993 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 6427146, 321357, 128543, 64271, 6748503, 6555689, 6491417, '3993 Big Cat Coins', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(53, '429DMGLO', NULL, 'Mobile Legends 429 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 85015, 4251, 1700, 850, 89266, 86715, 85865, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(54, '429DMMLBR', NULL, 'Mobile Legends 429 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 76686, 3834, 1534, 767, 80520, 78220, 77453, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(55, '4394DMGLO', NULL, 'Mobile Legends 4.394 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 814392, 40720, 16288, 8144, 855112, 830680, 822536, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(56, '4BCC', NULL, '4 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 9505, 475, 190, 95, 9980, 9695, 9600, '4 Big Cat Coins', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(57, '500P65DMGLO', NULL, 'Mobile Legends First Top Up 500+65 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 108274, 5414, 2165, 1083, 113688, 110439, 109357, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(58, '500P65DMPH', NULL, 'Mobile Legends First Top Up 500+65 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 148469, 7423, 2969, 1485, 155892, 151438, 149954, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(59, '500P65MLBR', NULL, 'Mobile Legends First Top Up 500+65 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 98437, 4922, 1969, 984, 103359, 100406, 99421, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(60, '50P5DMMLBR', NULL, 'Mobile Legends First Top Up 50+5 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 9708, 485, 194, 97, 10193, 9902, 9805, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(61, '50P5DMPH', NULL, 'Mobile Legends First Top Up 50+5 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 15209, 760, 304, 152, 15969, 15513, 15361, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(62, '514DMGLO', NULL, 'Mobile Legends 514 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 102025, 5101, 2041, 1020, 107126, 104066, 103045, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(63, '516DMMLBR', NULL, 'Mobile Legends 516 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 92183, 4609, 1844, 922, 96792, 94027, 93105, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(64, '53MLI', NULL, 'Mobile Legends Cek Username', 'MOBILE LEGENDS', 'Umum', 'Top Up', 5, 0, 0, 0, 5, 5, 5, 'Cek username Mobile Legends.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(65, '5532DMGLO', NULL, 'Mobile Legends 5.532 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1019719, 50986, 20394, 10197, 1070705, 1040113, 1029916, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(66, '5532DMMLBR', NULL, 'Mobile Legends 5.532 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 922156, 46108, 18443, 9222, 968264, 940599, 931378, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(67, '56DMPH', NULL, 'Mobile Legends 56 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 13681, 684, 274, 137, 14365, 13955, 13818, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(68, '570DMPH', NULL, 'Mobile Legends 570 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 136788, 6839, 2736, 1368, 143627, 139524, 138156, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(69, '598BCC', NULL, '598 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 1455000, 72750, 29100, 14550, 1527750, 1484100, 1469550, '598+150 BCC. bonus dapat berubah. Masukkan ID dan Server.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(70, '5DMPH', NULL, 'Mobile Legends 5 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1250, 63, 25, 13, 1313, 1275, 1263, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(71, '600DMGLO', NULL, 'Mobile Legends 600 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 119035, 5952, 2381, 1190, 124987, 121416, 120225, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(72, '600DMMLBR', NULL, 'Mobile Legends 600 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 107544, 5377, 2151, 1075, 112921, 109695, 108619, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(73, '6042DMPH', NULL, 'Mobile Legends 6.042 Diamonds (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1228933, 61447, 24579, 12289, 1290380, 1253512, 1241222, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(74, '60Bonds', NULL, 'Arena Breakout 60 Bonds', 'Arena Breakout', 'Umum', 'Top Up', 13882, 694, 278, 139, 14576, 14160, 14021, '60 Bonds + 6 Bonus, bonus dapat berubah sewaktu2. Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(75, '6238DMGLO', NULL, 'Mobile Legends 6.238 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1155679, 57784, 23114, 11557, 1213463, 1178793, 1167236, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(76, '630Bonds', NULL, 'Arena Breakout 630 Bonds', 'Arena Breakout', 'Umum', 'Top Up', 135481, 6774, 2710, 1355, 142255, 138191, 136836, '630 Bonds + 45 Bonus, bonus dapat berubah sewaktu2. Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(77, '6500Bonds', NULL, 'Arena Breakout 6.500 Bonds', 'Arena Breakout', 'Umum', 'Top Up', 1353769, 67688, 27075, 13538, 1421457, 1380844, 1367307, '6500 Bonds + 320 Bonus, bonus dapat berubah sewaktu2. Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(78, '6BCC', NULL, '6 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 12399, 620, 248, 124, 13019, 12647, 12523, '6+1 BCC. bonus dapat berubah. Masukkan ID dan Server.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(79, '706DMGLO', NULL, 'Mobile Legends 706 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 135985, 6799, 2720, 1360, 142784, 138705, 137345, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(80, '706DMMLBR', NULL, 'Mobile Legends 706 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 122903, 6145, 2458, 1229, 129048, 125361, 124132, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(81, '72BCC', NULL, '72 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 135517, 6776, 2710, 1355, 142293, 138227, 136872, '72 Big Cat Coins', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(82, '748BCC', NULL, '748 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 1445522, 72276, 28910, 14455, 1517798, 1474432, 1459977, '748 Big Cat Coins', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(83, '7727DMGLO', NULL, 'Mobile Legends 7.727 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1426378, 71319, 28528, 14264, 1497697, 1454906, 1440642, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(84, '792DMMLBR', NULL, 'Mobile Legends 792 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 138264, 6913, 2765, 1383, 145177, 141029, 139647, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(85, '86DMGLO', NULL, 'Mobile Legends 86 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 17020, 851, 340, 170, 17871, 17360, 17190, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(86, '86DMMLBR', NULL, 'Mobile Legends 86 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 15371, 769, 307, 154, 16140, 15678, 15525, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(87, '878DMGLO', NULL, 'Mobile Legends 878 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 169975, 8499, 3400, 1700, 178474, 173375, 171675, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(88, '878DMMLBR', NULL, 'Mobile Legends 878 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 153623, 7681, 3072, 1536, 161304, 156695, 155159, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(89, '9012BCC', NULL, '9012 Big Cat Coins', 'Ragnarok M: Eternal Love', 'Umum', 'Top Up', 15532557, 776628, 310651, 155326, 16309185, 15843208, 15687883, '9012 Big Cat Coins', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(90, '9288DMGLO', NULL, 'Mobile Legends 9.288 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1699515, 84976, 33990, 16995, 1784491, 1733505, 1716510, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(91, '9288DMMLBR', NULL, 'Mobile Legends 9.288 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1536818, 76841, 30736, 15368, 1613659, 1567554, 1552186, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(92, '963DMGLO', NULL, 'Mobile Legends 963 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 186985, 9349, 3740, 1870, 196334, 190725, 188855, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(93, '963DMMLBR', NULL, 'Mobile Legends 963 Diamonds (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 166797, 8340, 3336, 1668, 175137, 170133, 168465, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(94, 'ABBPL', NULL, 'Arena Breakout Battle Pass Lanjutan', 'Arena Breakout', 'Umum', 'Top Up', 53982, 2699, 1080, 540, 56681, 55062, 54522, 'Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(95, 'ABBPP', NULL, 'Arena Breakout Battle Pass Premium', 'Arena Breakout', 'Umum', 'Top Up', 156361, 7818, 3127, 1564, 164179, 159488, 157925, 'Masukkin User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(96, 'ACER1180T', NULL, 'Ace Racer 1180 Tokens', 'Ace Racer', 'Umum', 'Top Up', 229288, 11464, 4586, 2293, 240752, 233874, 231581, 'Masukkan User Id.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(97, 'ACER250T', NULL, 'Ace Racer 250 Tokens', 'Ace Racer', 'Umum', 'Top Up', 50749, 2537, 1015, 507, 53286, 51764, 51256, 'Masukkan User Id.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(98, 'ACER2880T', NULL, 'Ace Racer 2880 Tokens', 'Ace Racer', 'Umum', 'Top Up', 583996, 29200, 11680, 5840, 613196, 595676, 589836, 'Masukkan User Id.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(99, 'ACER5880T', NULL, 'Ace Racer 5880 Tokens', 'Ace Racer', 'Umum', 'Top Up', 1145040, 57252, 22901, 11450, 1202292, 1167941, 1156490, 'Masukkan User Id.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(100, 'ACER60T', NULL, 'Ace Racer 60 Tokens', 'Ace Racer', 'Umum', 'Top Up', 12506, 625, 250, 125, 13131, 12756, 12631, 'Masukkan User Id.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(101, 'ACER680T', NULL, 'Ace Racer 680 Tokens', 'Ace Racer', 'Umum', 'Top Up', 127280, 6364, 2546, 1273, 133644, 129826, 128553, 'Masukkan User Id.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(102, 'AOV1430', NULL, 'AOV 1430 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 268494, 13425, 5370, 2685, 281919, 273864, 271179, 'AOV 1430 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(103, 'AOV18', NULL, 'AOV 18 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 5225, 261, 105, 52, 5486, 5330, 5277, 'AOV 18 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(104, 'AOV230', NULL, 'AOV 230 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 44770, 2239, 895, 448, 47009, 45665, 45218, 'AOV 230 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(105, 'AOV2390', NULL, 'AOV 2390 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 447473, 22374, 8949, 4475, 469847, 456422, 451948, 'AOV 2390 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(106, 'AOV24050', NULL, 'AOV 24050 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 4342525, 217126, 86851, 43425, 4559651, 4429376, 4385950, 'AOV 24050 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(107, 'AOV40', NULL, 'AOV 40 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 8954, 448, 179, 90, 9402, 9133, 9044, 'AOV 40 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(108, 'AOV470', NULL, 'AOV 470 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 89515, 4476, 1790, 895, 93991, 91305, 90410, 'AOV 470 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(109, 'AOV4800', NULL, 'AOV 4800 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 916025, 45801, 18321, 9160, 961826, 934346, 925185, 'AOV 4800 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(110, 'AOV48200', NULL, 'AOV 48200 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 8685025, 434251, 173701, 86850, 9119276, 8858726, 8771875, 'AOV 48200 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(111, 'AOV7', NULL, 'AOV 7 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 1900, 95, 38, 19, 1995, 1938, 1919, 'AOV 7 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(112, 'AOV90', NULL, 'AOV 90 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 17908, 895, 358, 179, 18803, 18266, 18087, 'AOV 90 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(113, 'AOV950', NULL, 'AOV 950 Vouchers', 'ARENA OF VALOR', 'Umum', 'Top Up', 179004, 8950, 3580, 1790, 187954, 182584, 180794, 'AOV 950 Vouchers', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(114, 'AU2144', NULL, 'AU2 144 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 27615, 1381, 552, 276, 28996, 28167, 27891, 'AU2 Mobile 144 Diamonds', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(115, 'AU21536', NULL, 'AU2 1.536 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 284163, 14208, 5683, 2842, 298371, 289846, 287005, 'AU2 Mobile 1536 Diamonds', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(116, 'AU22376', NULL, 'AU2 2.376 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 417175, 20859, 8344, 4172, 438034, 425519, 421347, 'AU2 Mobile 2376 Diamonds', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(117, 'AU2360', NULL, 'AU2 360 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 71333, 3567, 1427, 713, 74900, 72760, 72046, 'AU2 Mobile 360 Diamonds', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(118, 'AU23936', NULL, 'AU2 3.936 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 702188, 35109, 14044, 7022, 737297, 716232, 709210, 'AU2 Mobile 3936 Diamonds', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(119, 'AU272', NULL, 'AU2 72 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 14295, 715, 286, 143, 15010, 14581, 14438, 'AU2 Mobile 72 Diamonds', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(120, 'AU27776', NULL, 'AU2 7.776 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 1424175, 71209, 28484, 14242, 1495384, 1452659, 1438417, 'AU2 Mobile 7776 Diamonds', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(121, 'AU2816', NULL, 'AU2 816 Diamonds', 'AU2 MOBILE', 'Umum', 'Top Up', 141650, 7083, 2833, 1417, 148733, 144483, 143067, 'AU2 Mobile 816 Diamonds', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(122, 'AXS10', NULL, 'Axis 10.000', 'AXIS', 'Umum', 'Top Up', 10705, 535, 214, 107, 11240, 10919, 10812, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(123, 'AXS100', NULL, 'Axis 100.000', 'AXIS', 'Umum', 'Top Up', 96875, 4844, 1938, 969, 101719, 98813, 97844, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(124, 'AXS20', NULL, 'Axis 20.000', 'AXIS', 'Umum', 'Top Up', 21305, 1065, 426, 213, 22370, 21731, 21518, 'Reguler', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(125, 'AXS30', NULL, 'Axis 30.000', 'AXIS', 'Umum', 'Top Up', 29770, 1489, 595, 298, 31259, 30365, 30068, 'Reguler', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(126, 'AXS50', NULL, 'Axis 50.000', 'AXIS', 'Umum', 'Top Up', 49612, 2481, 992, 496, 52093, 50604, 50108, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(127, 'BYU10', NULL, 'by.U 10.000', 'by.U', 'Umum', 'Top Up', 10115, 506, 202, 101, 10621, 10317, 10216, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(128, 'BYU100', NULL, 'by.U 100.000', 'by.U', 'Umum', 'Top Up', 99225, 4961, 1985, 992, 104186, 101210, 100217, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(129, 'BYU20', NULL, 'by.U 20.000', 'by.U', 'Umum', 'Top Up', 19960, 998, 399, 200, 20958, 20359, 20160, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(130, 'BYU30', NULL, 'by.U 30.000', 'by.U', 'Umum', 'Top Up', 29985, 1499, 600, 300, 31484, 30585, 30285, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(131, 'BYU40', NULL, 'by.U 40.000', 'by.U', 'Umum', 'Top Up', 39875, 1994, 798, 399, 41869, 40673, 40274, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(132, 'BYU50', NULL, 'by.U 50.000', 'by.U', 'Umum', 'Top Up', 49825, 2491, 997, 498, 52316, 50822, 50323, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(133, 'COD1056', NULL, 'Call of Duty Mobile 1056 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 189950, 9498, 3799, 1900, 199448, 193749, 191850, 'Call of Duty Mobile 1056CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(134, 'COD106', NULL, 'Call of Duty Mobile 106 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 17850, 893, 357, 179, 18743, 18207, 18029, 'Call of Duty Mobile 106CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(135, 'COD1584', NULL, 'Call of Duty Mobile 1584 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 284950, 14248, 5699, 2850, 299198, 290649, 287800, 'Call of Duty Mobile 1584', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(136, 'COD26', NULL, 'Call of Duty Mobile 26 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 4700, 235, 94, 47, 4935, 4794, 4747, 'Call of Duty Mobile 26CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(137, 'COD264', NULL, 'Call of Duty Mobile 264 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 45000, 2250, 900, 450, 47250, 45900, 45450, 'Call of Duty Mobile 264CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(138, 'COD2640', NULL, 'Call of Duty Mobile 2640 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 474950, 23748, 9499, 4750, 498698, 484449, 479700, 'Call of Duty Mobile 2640CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(139, 'COD528', NULL, 'Call of Duty Mobile 528 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 94950, 4748, 1899, 950, 99698, 96849, 95900, 'Call of Duty Mobile 528CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(140, 'COD5280', NULL, 'Call of Duty Mobile 5280 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 930100, 46505, 18602, 9301, 976605, 948702, 939401, 'Call of Duty Mobile 5280CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(141, 'COD53', NULL, 'Call of Duty Mobile 53 CP', 'Call of Duty MOBILE', 'Umum', 'Top Up', 9454, 473, 189, 95, 9927, 9643, 9549, 'Call of Duty Mobile 53CP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(142, 'DAN100K', NULL, 'DANA 100.000', 'DANA', 'Umum', 'Top Up', 100150, 5008, 2003, 1002, 105158, 102153, 101152, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(143, 'DAN400K', NULL, 'DANA 400.000', 'DANA', 'Umum', 'Top Up', 400065, 20003, 8001, 4001, 420068, 408066, 404066, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(144, 'DANA10', NULL, 'DANA 10.000', 'DANA', 'Umum', 'Top Up', 10280, 514, 206, 103, 10794, 10486, 10383, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(145, 'DANA150', NULL, 'DANA 150.000', 'DANA', 'Umum', 'Top Up', 150150, 7508, 3003, 1502, 157658, 153153, 151652, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(146, 'DANA20', NULL, 'DANA 20.000', 'DANA', 'Umum', 'Top Up', 20360, 1018, 407, 204, 21378, 20767, 20564, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(147, 'DANA30', NULL, 'DANA 30.000', 'DANA', 'Umum', 'Top Up', 30084, 1504, 602, 301, 31588, 30686, 30385, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(148, 'DANA40', NULL, 'DANA 40.000', 'DANA', 'Umum', 'Top Up', 40065, 2003, 801, 401, 42068, 40866, 40466, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(149, 'DANA5', NULL, 'DANA 5.000', 'DANA', 'Umum', 'Top Up', 5305, 265, 106, 53, 5570, 5411, 5358, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(150, 'DANA50', NULL, 'DANA 50.000', 'DANA', 'Umum', 'Top Up', 50150, 2508, 1003, 502, 52658, 51153, 50652, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(151, 'EC1118', NULL, 'Eternal City 1118 Gems', 'Eternal City', 'Umum', 'Top Up', 227213, 11361, 4544, 2272, 238574, 231757, 229485, 'Eternal City 1118 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(152, 'EC1398', NULL, 'Eternal City 1398 Gems', 'Eternal City', 'Umum', 'Top Up', 284213, 14211, 5684, 2842, 298424, 289897, 287055, 'Eternal City 1398 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(153, 'EC2300', NULL, 'Eternal City 2300 Gems', 'Eternal City', 'Umum', 'Top Up', 455250, 22763, 9105, 4553, 478013, 464355, 459803, 'Eternal City 2300 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(154, 'EC358', NULL, 'Eternal City 358 Gems', 'Eternal City', 'Umum', 'Top Up', 71388, 3569, 1428, 714, 74957, 72816, 72102, 'Eternal City 358 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(155, 'EC3800', NULL, 'Eternal City 3800 Gems', 'Eternal City', 'Umum', 'Top Up', 759263, 37963, 15185, 7593, 797226, 774448, 766856, 'Eternal City 3800 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(156, 'EC558', NULL, 'Eternal City 558 Gems', 'Eternal City', 'Umum', 'Top Up', 113200, 5660, 2264, 1132, 118860, 115464, 114332, 'Eternal City 558 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(157, 'EC70', NULL, 'Eternal City 70 Gems', 'Eternal City', 'Umum', 'Top Up', 14310, 716, 286, 143, 15026, 14596, 14453, 'Eternal City 70 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(158, 'EC7000', NULL, 'Eternal City 7000 Gems', 'Eternal City', 'Umum', 'Top Up', 1424275, 71214, 28486, 14243, 1495489, 1452761, 1438518, 'Eternal City 7000 Gems', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(159, 'FF100', NULL, 'Free Fire 100 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 14800, 740, 296, 148, 15540, 15096, 14948, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(160, 'FF1000', NULL, 'Free Fire 1000 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 117955, 5898, 2359, 1180, 123853, 120314, 119135, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(161, 'FF12', NULL, 'Free Fire 12 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 2045, 102, 41, 20, 2147, 2086, 2065, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(162, 'FF140', NULL, 'Free Fire 140 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 16858, 843, 337, 169, 17701, 17195, 17027, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(163, 'FF1450', NULL, 'Free Fire 1450 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 185800, 9290, 3716, 1858, 195090, 189516, 187658, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(164, 'FF160', NULL, 'Free Fire 160 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 20197, 1010, 404, 202, 21207, 20601, 20399, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(165, 'FF2000', NULL, 'Free Fire 2000 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 237245, 11862, 4745, 2372, 249107, 241990, 239617, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(166, 'FF210', NULL, 'Free Fire 210 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 25610, 1281, 512, 256, 26891, 26122, 25866, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(167, 'FF2720', NULL, 'Free Fire 2720 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 323936, 16197, 6479, 3239, 340133, 330415, 327175, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(168, 'FF280', NULL, 'Free Fire 280 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 34150, 1708, 683, 342, 35858, 34833, 34492, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(169, 'FF355', NULL, 'Free Fire 355 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 42220, 2111, 844, 422, 44331, 43064, 42642, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(170, 'FF3640', NULL, 'Free Fire 3640 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 437530, 21877, 8751, 4375, 459407, 446281, 441905, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(171, 'FF425', NULL, 'Free Fire 425 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 51655, 2583, 1033, 517, 54238, 52688, 52172, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(172, 'FF4720', NULL, 'Free Fire 4720 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 610500, 30525, 12210, 6105, 641025, 622710, 616605, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(173, 'FF5', NULL, 'Free Fire 5 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 835, 42, 17, 8, 877, 852, 843, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(174, 'FF50', NULL, 'Free Fire 50 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 6296, 315, 126, 63, 6611, 6422, 6359, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(175, 'FF500', NULL, 'Free Fire 500 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 61160, 3058, 1223, 612, 64218, 62383, 61772, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(176, 'FF545', NULL, 'Free Fire 545 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 65729, 3286, 1315, 657, 69015, 67044, 66386, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(177, 'FF70', NULL, 'Free Fire 70 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 9130, 457, 183, 91, 9587, 9313, 9221, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(178, 'FF720', NULL, 'Free Fire 720 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 84747, 4237, 1695, 847, 88984, 86442, 85594, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(179, 'FF7290', NULL, 'Free Fire 7290 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 910525, 45526, 18211, 9105, 956051, 928736, 919630, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(180, 'FF860', NULL, 'Free Fire 860 Diamond', 'FREE FIRE', 'Umum', 'Top Up', 101292, 5065, 2026, 1013, 106357, 103318, 102305, 'Jumlah diamond sesuai diamond normal, bonus tidak dihitung', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(181, 'FFBPC', NULL, 'Free Fire BP Card', 'FREE FIRE', 'Umum', 'Top Up', 39167, 1958, 783, 392, 41125, 39950, 39559, 'Free Fire BP Card', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(182, 'FFLUP', NULL, 'Free Fire Level Up Pass', 'FREE FIRE', 'Umum', 'Top Up', 13258, 663, 265, 133, 13921, 13523, 13391, 'Jumlah Diamond Tergantung Level Akun Anda.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(183, 'FFMB', NULL, 'Free Fire Membership Bulanan', 'FREE FIRE', 'Umum', 'Top Up', 78358, 3918, 1567, 784, 82276, 79925, 79142, 'Instant 500 diamond dan 70 diamond per hari selama 30 hari (Wajib Login untuk mendapatkan diamond)', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(184, 'FFMMG', NULL, 'Free Fire Membership Mingguan', 'FREE FIRE', 'Umum', 'Top Up', 26136, 1307, 523, 261, 27443, 26659, 26397, 'Instant 100 diamond dan 50 diamond per hari selama 7 hari (Wajib Login untuk mendapatkan diamond)', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(185, 'GI1980GC', NULL, 'Genshin Impact 1980+260 Genesis Crystals', 'Genshin Impact', 'Umum', 'Top Up', 378307, 18915, 7566, 3783, 397222, 385873, 382090, 'Gabungan id server dan UID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(186, 'GI300GC', NULL, 'Genshin Impact 300+30 Genesis Crystals', 'Genshin Impact', 'Umum', 'Top Up', 57962, 2898, 1159, 580, 60860, 59121, 58542, 'Gabungan id server dan UID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(187, 'GI3280GC', NULL, 'Genshin Impact 3280+600 Genesis Crystals', 'Genshin Impact', 'Umum', 'Top Up', 582163, 29108, 11643, 5822, 611271, 593806, 587985, 'Gabungan id server dan UID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(188, 'GI60GC', NULL, 'Genshin Impact 60 Genesis Crystals', 'Genshin Impact', 'Umum', 'Top Up', 11351, 568, 227, 114, 11919, 11578, 11465, 'Gabungan id server dan UID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(189, 'GI6480GC', NULL, 'Genshin Impact 6480+1600 Genesis Crystals', 'Genshin Impact', 'Umum', 'Top Up', 1164608, 58230, 23292, 11646, 1222838, 1187900, 1176254, 'Gabungan id server dan UID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(190, 'GI980GC', NULL, 'Genshin Impact 980+110 Genesis Crystals', 'Genshin Impact', 'Umum', 'Top Up', 174450, 8723, 3489, 1745, 183173, 177939, 176195, 'Gabungan id server dan UID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(191, 'GIWM', NULL, 'Genshin Impact Blessing of the Welkin Moon', 'Genshin Impact', 'Umum', 'Top Up', 57962, 2898, 1159, 580, 60860, 59121, 58542, 'Login Setiap hari selama 30 hari mendapatkan 300 Genesis Crystal secara langsung (1x) dan mendapatkan 90 Primogem setiap hari', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(192, 'GP100KRI', NULL, 'Google Play Rp. 100.000 INDONESIA REGION', 'GOOGLE PLAY INDONESIA', 'Umum', 'Top Up', 98481, 4924, 1970, 985, 103405, 100451, 99466, 'Google Play Gift Card Indonesia Rp. 100.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(193, 'GP10KRI', NULL, 'Google Play Rp. 10.000 INDONESIA REGION', 'GOOGLE PLAY INDONESIA', 'Umum', 'Top Up', 9851, 493, 197, 99, 10344, 10048, 9950, 'Google Play Gift Card Indonesia Rp. 10.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(194, 'GP20KRI', NULL, 'Google Play Rp. 20.000 INDONESIA REGION', 'GOOGLE PLAY INDONESIA', 'Umum', 'Top Up', 19702, 985, 394, 197, 20687, 20096, 19899, 'Google Play Gift Card Indonesia Rp. 20.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(195, 'GP50KRI', NULL, 'Google Play Rp. 50.000 INDONESIA REGION', 'GOOGLE PLAY INDONESIA', 'Umum', 'Top Up', 49253, 2463, 985, 493, 51716, 50238, 49746, 'Google Play Gift Card Indonesia Rp. 50.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(196, 'GP5KRI', NULL, 'Google Play Rp. 5.000 INDONESIA REGION', 'GOOGLE PLAY INDONESIA', 'Umum', 'Top Up', 4929, 246, 99, 49, 5175, 5028, 4978, 'Google Play Gift Card Indonesia Rp. 5.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(197, 'GPY100K', NULL, 'Go Pay 100.000', 'GO PAY', 'Umum', 'Top Up', 101000, 5050, 2020, 1010, 106050, 103020, 102010, 'Masukan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(198, 'GPY20K', NULL, 'Go Pay 20.000', 'GO PAY', 'Umum', 'Top Up', 20985, 1049, 420, 210, 22034, 21405, 21195, 'Masukan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(199, 'GPY25K', NULL, 'Go Pay 25.000', 'GO PAY', 'Umum', 'Top Up', 25985, 1299, 520, 260, 27284, 26505, 26245, 'Masukan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(200, 'GPY30K', NULL, 'Go Pay 30.000', 'GO PAY', 'Umum', 'Top Up', 31000, 1550, 620, 310, 32550, 31620, 31310, 'Masukan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(201, 'GPY40K', NULL, 'Go Pay 40.000', 'GO PAY', 'Umum', 'Top Up', 41000, 2050, 820, 410, 43050, 41820, 41410, 'Masukan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(202, 'GPY50K', NULL, 'Go Pay 50.000', 'GO PAY', 'Umum', 'Top Up', 51000, 2550, 1020, 510, 53550, 52020, 51510, 'Masukan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(203, 'GPY60K', NULL, 'Go Pay 60.000', 'GO PAY', 'Umum', 'Top Up', 61000, 3050, 1220, 610, 64050, 62220, 61610, 'Masukkan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(204, 'GPY70K', NULL, 'Go Pay 70.000', 'GO PAY', 'Umum', 'Top Up', 71000, 3550, 1420, 710, 74550, 72420, 71710, 'Masukan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(205, 'GPY80K', NULL, 'Go Pay 80.000', 'GO PAY', 'Umum', 'Top Up', 81000, 4050, 1620, 810, 85050, 82620, 81810, 'Masukkan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(206, 'GPY90K', NULL, 'Go Pay 90.000', 'GO PAY', 'Umum', 'Top Up', 91000, 4550, 1820, 910, 95550, 92820, 91910, 'Masukkan no HP', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(207, 'GU1850', NULL, 'Garena Undawn 1.850 RC', 'Undawn', 'Umum', 'Top Up', 274399, 13720, 5488, 2744, 288119, 279887, 277143, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(208, 'GU250', NULL, 'Garena Undawn 250 RC', 'Undawn', 'Umum', 'Top Up', 42249, 2112, 845, 422, 44361, 43094, 42671, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(209, 'GU2850', NULL, 'Garena Undawn 2.800 RC', 'Undawn', 'Umum', 'Top Up', 411284, 20564, 8226, 4113, 431848, 419510, 415397, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(210, 'GU33000', NULL, 'Garena Undawn 33.000 RC', 'Undawn', 'Umum', 'Top Up', 4342525, 217126, 86851, 43425, 4559651, 4429376, 4385950, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(211, 'GU450', NULL, 'Garena Undawn 450 RC', 'Undawn', 'Umum', 'Top Up', 69450, 3473, 1389, 695, 72923, 70839, 70145, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(212, 'GU4750', NULL, 'Garena Undawn 4.750 RC', 'Undawn', 'Umum', 'Top Up', 686084, 34304, 13722, 6861, 720388, 699806, 692945, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(213, 'GU6650', NULL, 'Garena Undawn 66.500 RC', 'Undawn', 'Umum', 'Top Up', 9041975, 452099, 180840, 90420, 9494074, 9222815, 9132395, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(214, 'GU80', NULL, 'Garena Undawn 80 RC', 'Undawn', 'Umum', 'Top Up', 14550, 728, 291, 146, 15278, 14841, 14696, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19');
INSERT INTO `products` (`id`, `code`, `images`, `title`, `brand`, `type`, `category`, `seller_price`, `profit`, `profit_gold`, `profit_platinum`, `selling_price`, `selling_price_gold`, `selling_price_platinum`, `description`, `type_transaction`, `provider`, `status`, `created_at`, `updated_at`) VALUES
(215, 'GU920', NULL, 'Garena Undawn 920 RC', 'Undawn', 'Umum', 'Top Up', 139536, 6977, 2791, 1395, 146513, 142327, 140931, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(216, 'GU9600', NULL, 'Garena Undawn 9.600 RC', 'Undawn', 'Umum', 'Top Up', 1373084, 68654, 27462, 13731, 1441738, 1400546, 1386815, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(217, 'GUGF', NULL, 'Garena Undawn Growth Fund', 'Undawn', 'Umum', 'Top Up', 88442, 4422, 1769, 884, 92864, 90211, 89326, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(218, 'GUGGPP', NULL, 'Garena Undawn Glory Pass Premium', 'Undawn', 'Umum', 'Top Up', 132783, 6639, 2656, 1328, 139422, 135439, 134111, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(219, 'GUKB', NULL, 'Garena Undawn Kartu Bulanan', 'Undawn', 'Umum', 'Top Up', 44380, 2219, 888, 444, 46599, 45268, 44824, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(220, 'GUKM', NULL, 'Garena Undawn Kartu Mingguan', 'Undawn', 'Umum', 'Top Up', 26641, 1332, 533, 266, 27973, 27174, 26907, 'Masukkan ID Player.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(221, 'HG100', NULL, 'Hago 100 Diamonds', 'HAGO', 'Umum', 'Top Up', 29325, 1466, 587, 293, 30791, 29912, 29618, 'Masukkan Player ID Hago Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(222, 'HG150', NULL, 'Hago 150 Diamonds', 'HAGO', 'Umum', 'Top Up', 43875, 2194, 878, 439, 46069, 44753, 44314, 'Masukkan Player ID Hago Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(223, 'HG80', NULL, 'Hago 80 Diamonds', 'HAGO', 'Umum', 'Top Up', 23430, 1172, 469, 234, 24602, 23899, 23664, 'Masukkan Player ID Hago Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(224, 'HG90', NULL, 'Hago 90 Diamonds', 'HAGO', 'Umum', 'Top Up', 26335, 1317, 527, 263, 27652, 26862, 26598, 'Masukkan Player ID Hago Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(225, 'HOK12KT', NULL, 'Honor of Kings 1.200 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 187175, 9359, 3744, 1872, 196534, 190919, 189047, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(226, 'HOK16T', NULL, 'Honor of Kings 16 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 2631, 132, 53, 26, 2763, 2684, 2657, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(227, 'HOK240T', NULL, 'Honor of Kings 240 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 38377, 1919, 768, 384, 40296, 39145, 38761, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(228, 'HOK24KT', NULL, 'Honor of Kings 2.400 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 375983, 18799, 7520, 3760, 394782, 383503, 379743, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(229, 'HOK400T', NULL, 'Honor of Kings 400 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 67781, 3389, 1356, 678, 71170, 69137, 68459, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(230, 'HOK4KT', NULL, 'Honor of Kings 4.000 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 627573, 31379, 12551, 6276, 658952, 640124, 633849, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(231, 'HOK560T', NULL, 'Honor of Kings 560 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 92342, 4617, 1847, 923, 96959, 94189, 93265, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(232, 'HOK800T', NULL, 'Honor of Kings 800 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 135536, 6777, 2711, 1355, 142313, 138247, 136891, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(233, 'HOK80T', NULL, 'Honor of Kings 80 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 12861, 643, 257, 129, 13504, 13118, 12990, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(234, 'HOK8KT', NULL, 'Honor of Kings 8.000 Tokens', 'Honor of Kings', 'Umum', 'Top Up', 1256547, 62827, 25131, 12565, 1319374, 1281678, 1269112, 'Token Utama, bonus sesuai akun pengguna', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(235, 'HOKWC', NULL, 'Honor of Kings Weekly Card', 'Honor of Kings', 'Umum', 'Top Up', 12948, 647, 259, 129, 13595, 13207, 13077, 'Masukkan Player ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(236, 'HOKWCP', NULL, 'Honor of Kings Weekly Card Plus', 'Honor of Kings', 'Umum', 'Top Up', 40584, 2029, 812, 406, 42613, 41396, 40990, 'Masukkan Player ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(237, 'HSR60OS', NULL, 'Honkai Star Rail 60 Oneiric Shard', 'Honkai Star Rail', 'Umum', 'Top Up', 11786, 589, 236, 118, 12375, 12022, 11904, 'Masukkan User ID dan server. Bonus bisa berubah sewaktu2.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(238, 'INDST10', NULL, 'Indosat 10.000', 'INDOSAT', 'Umum', 'Top Up', 10710, 536, 214, 107, 11246, 10924, 10817, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(239, 'INDST100', NULL, 'Indosat 100.000', 'INDOSAT', 'Umum', 'Top Up', 97200, 4860, 1944, 972, 102060, 99144, 98172, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(240, 'INDST15', NULL, 'Indosat 15.000', 'INDOSAT', 'Umum', 'Top Up', 15560, 778, 311, 156, 16338, 15871, 15716, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(241, 'INDST20', NULL, 'Indosat 20.000', 'INDOSAT', 'Umum', 'Top Up', 20400, 1020, 408, 204, 21420, 20808, 20604, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(242, 'INDST30', NULL, 'Indosat 30.000', 'INDOSAT', 'Umum', 'Top Up', 30500, 1525, 610, 305, 32025, 31110, 30805, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(243, 'INDST40', NULL, 'Indosat 40.000', 'INDOSAT', 'Umum', 'Top Up', 39850, 1993, 797, 399, 41843, 40647, 40249, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(244, 'INDST50', NULL, 'Indosat 50.000', 'INDOSAT', 'Umum', 'Top Up', 49475, 2474, 990, 495, 51949, 50465, 49970, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(245, 'INDST60', NULL, 'Indosat 60.000', 'INDOSAT', 'Umum', 'Top Up', 59250, 2963, 1185, 593, 62213, 60435, 59843, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(246, 'INDST70', NULL, 'Indosat 70.000', 'INDOSAT', 'Umum', 'Top Up', 68950, 3448, 1379, 690, 72398, 70329, 69640, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(247, 'INDST80', NULL, 'Indosat 80.000', 'INDOSAT', 'Umum', 'Top Up', 78775, 3939, 1576, 788, 82714, 80351, 79563, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(248, 'INDST90', NULL, 'Indosat 90.000', 'INDOSAT', 'Umum', 'Top Up', 88525, 4426, 1771, 885, 92951, 90296, 89410, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(249, 'LOLWR1375', NULL, 'League of Legends Wild Rift 1375 Wild Cores', 'League of Legends Wild Rift', 'Umum', 'Top Up', 145500, 7275, 2910, 1455, 152775, 148410, 146955, 'Masukkan Riot Id Anda + Tag. Buka halaman profil akun dan salin Riot ID+Tag menggunakan tombol yang tersedia disamping Riot ID. (Contoh: contohriotid#SEA)', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(250, 'LOLWR2400', NULL, 'League of Legends Wild Rift 2400 Wild Cores', 'League of Legends Wild Rift', 'Umum', 'Top Up', 242500, 12125, 4850, 2425, 254625, 247350, 244925, 'Masukkan Riot Id Anda + Tag. Buka halaman profil akun dan salin Riot ID+Tag menggunakan tombol yang tersedia disamping Riot ID. (Contoh: contohriotid#SEA)', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(251, 'LOLWR4000', NULL, 'League of Legends Wild Rift 4000 Wild Cores', 'League of Legends Wild Rift', 'Umum', 'Top Up', 388025, 19401, 7761, 3880, 407426, 395786, 391905, 'Masukkan Riot Id Anda + Tag. Buka halaman profil akun dan salin Riot ID+Tag menggunakan tombol yang tersedia disamping Riot ID. (Contoh: contohriotid#SEA)', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(252, 'LOLWR420', NULL, 'League of Legends Wild Rift 420 Wild Cores', 'League of Legends Wild Rift', 'Umum', 'Top Up', 48500, 2425, 970, 485, 50925, 49470, 48985, 'Masukkan Riot Id Anda + Tag. Buka halaman profil akun dan salin Riot ID+Tag menggunakan tombol yang tersedia disamping Riot ID. (Contoh: contohriotid#SEA)', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(253, 'LOLWR700', NULL, 'League of Legends Wild Rift 700 Wild Cores', 'League of Legends Wild Rift', 'Umum', 'Top Up', 77600, 3880, 1552, 776, 81480, 79152, 78376, 'Masukkan Riot Id Anda + Tag. Buka halaman profil akun dan salin Riot ID+Tag menggunakan tombol yang tersedia disamping Riot ID. (Contoh: contohriotid#SEA)', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(254, 'LOLWR8150', NULL, 'League of Legends Wild Rift 8150 Wild Cores', 'League of Legends Wild Rift', 'Umum', 'Top Up', 776025, 38801, 15521, 7760, 814826, 791546, 783785, 'Masukkan Riot Id Anda + Tag. Buka halaman profil akun dan salin Riot ID+Tag menggunakan tombol yang tersedia disamping Riot ID. (Contoh: contohriotid#SEA)', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(255, 'LTA1K', NULL, 'Lita 1.000 Coins', 'Lita', 'Umum', 'Top Up', 141865, 7093, 2837, 1419, 148958, 144702, 143284, 'Masukkan ID Pengguna, ID Pengguna Anda dapat ditemukan di profil Anda.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(256, 'LTA2K', NULL, 'Lita 2.000 Coins', 'Lita', 'Umum', 'Top Up', 280310, 14016, 5606, 2803, 294326, 285916, 283113, 'Masukkan ID Pengguna, ID Pengguna Anda dapat ditemukan di profil Anda.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(257, 'LTA300', NULL, 'Lita 300 Coins', 'Lita', 'Umum', 'Top Up', 35060, 1753, 701, 351, 36813, 35761, 35411, 'Masukkan ID Pengguna, ID Pengguna Anda dapat ditemukan di profil Anda.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(258, 'LTA5', NULL, 'Lita 5.000 Coins', 'Lita', 'Umum', 'Top Up', 663812, 33191, 13276, 6638, 697003, 677088, 670450, 'Masukkan ID Pengguna, ID Pengguna Anda dapat ditemukan di profil Anda.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(259, 'LTA600', NULL, 'Lita 600 Coins', 'Lita', 'Umum', 'Top Up', 70094, 3505, 1402, 701, 73599, 71496, 70795, 'Masukkan ID Pengguna, ID Pengguna Anda dapat ditemukan di profil Anda.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(260, 'MANGO10', NULL, 'Mango Live 10.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 39000, 1950, 780, 390, 40950, 39780, 39390, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(261, 'MANGO100', NULL, 'Mango Live 100.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 389650, 19483, 7793, 3897, 409133, 397443, 393547, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(262, 'MANGO1000', NULL, 'Mango Live 1.000.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 3895325, 194766, 77907, 38953, 4090091, 3973232, 3934278, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(263, 'MANGO20', NULL, 'Mango Live 20.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 77950, 3898, 1559, 780, 81848, 79509, 78730, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(264, 'MANGO250', NULL, 'Mango Live 250.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 973925, 48696, 19479, 9739, 1022621, 993404, 983664, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(265, 'MANGO5', NULL, 'Mango Live 5.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 19495, 975, 390, 195, 20470, 19885, 19690, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(266, 'MANGO50', NULL, 'Mango Live 50.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 194850, 9743, 3897, 1949, 204593, 198747, 196799, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(267, 'MANGO500', NULL, 'Mango Live 500.000 Diamonds', 'Mango Live', 'Umum', 'Top Up', 1947750, 97388, 38955, 19478, 2045138, 1986705, 1967228, 'masukan ID Mango Live', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(268, 'MCGG12', NULL, 'Magic Chess Go Go 12 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 3395, 170, 68, 34, 3565, 3463, 3429, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(269, 'MCGG170', NULL, 'Magic Chess Go Go 170 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 38371, 1919, 767, 384, 40290, 39138, 38755, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(270, 'MCGG19', NULL, 'Magic Chess Go Go 19 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 4955, 248, 99, 50, 5203, 5054, 5005, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(271, 'MCGG240', NULL, 'Magic Chess Go Go 240 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 54344, 2717, 1087, 543, 57061, 55431, 54887, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(272, 'MCGG28', NULL, 'Magic Chess Go Go 28 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 7226, 361, 145, 72, 7587, 7371, 7298, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(273, 'MCGG296', NULL, 'Magic Chess Go Go 296 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 66660, 3333, 1333, 667, 69993, 67993, 67327, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(274, 'MCGG2K10', NULL, 'Magic Chess Go Go 2.010 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 432189, 21609, 8644, 4322, 453798, 440833, 436511, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(275, 'MCGG408', NULL, 'Magic Chess Go Go 408 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 90143, 4507, 1803, 901, 94650, 91946, 91044, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(276, 'MCGG44', NULL, 'Magic Chess Go Go 44 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 9911, 496, 198, 99, 10407, 10109, 10010, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(277, 'MCGG4830', NULL, 'Magic Chess Go Go 4.830 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 996232, 49812, 19925, 9962, 1046044, 1016157, 1006194, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(278, 'MCGG5', NULL, 'Magic Chess Go Go 5 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 1240, 62, 25, 12, 1302, 1265, 1252, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(279, 'MCGG568', NULL, 'Magic Chess Go Go 568 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 123503, 6175, 2470, 1235, 129678, 125973, 124738, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(280, 'MCGG59', NULL, 'Magic Chess Go Go 59 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 13593, 680, 272, 136, 14273, 13865, 13729, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(281, 'MCGG85', NULL, 'Magic Chess Go Go 85 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 19679, 984, 394, 197, 20663, 20073, 19876, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(282, 'MCGG875', NULL, 'Magic Chess Go Go 875 Diamonds', 'Magic Chess', 'Umum', 'Top Up', 191441, 9572, 3829, 1914, 201013, 195270, 193355, 'Masukkan ID dan Server Anda', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(283, 'ML100D', NULL, 'MOBILELEGEND - 100 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 26670, 1334, 533, 267, 28004, 27203, 26937, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(284, 'ML1050D', NULL, 'MOBILELEGEND - 1050 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 257710, 12886, 5154, 2577, 270596, 262864, 260287, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(285, 'ML1084MY', NULL, 'Mobile Legends 1.084 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 265179, 13259, 5304, 2652, 278438, 270483, 267831, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(286, 'ML10K50D', NULL, 'MOBILELEGEND - 10050 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 2364310, 118216, 47286, 23643, 2482526, 2411596, 2387953, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(287, 'ML112D', NULL, 'MOBILELEGEND - 112 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 30110, 1506, 602, 301, 31616, 30712, 30411, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(288, 'ML1220D', NULL, 'MOBILELEGEND - 1220 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 305590, 15280, 6112, 3056, 320870, 311702, 308646, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(289, 'ML12D', NULL, 'MOBILELEGEND - 12 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 3439, 172, 69, 34, 3611, 3508, 3473, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(290, 'ML140MY', NULL, 'Mobile Legends 140 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 35996, 1800, 720, 360, 37796, 36716, 36356, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(291, 'ML1412D', NULL, 'MOBILELEGEND - 1412 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 351343, 17567, 7027, 3513, 368910, 358370, 354856, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(292, 'ML1446MY', NULL, 'Mobile Legends 1.446 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 359815, 17991, 7196, 3598, 377806, 367011, 363413, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(293, 'ML14MY', NULL, 'Mobile Legends 14 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 3545, 177, 71, 35, 3722, 3616, 3580, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(294, 'ML16K80D', NULL, 'MOBILELEGEND - 16080 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 3798682, 189934, 75974, 37987, 3988616, 3874656, 3836669, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(295, 'ML172D', NULL, 'MOBILELEGEND - 172 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 44769, 2238, 895, 448, 47007, 45664, 45217, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(296, 'ML19D', NULL, 'MOBILELEGEND - 19 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 6355, 318, 127, 64, 6673, 6482, 6419, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(297, 'ML2010D', NULL, 'MOBILELEGEND - 2010 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 472250, 23613, 9445, 4723, 495863, 481695, 476973, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(298, 'ML20K100D', NULL, 'MOBILELEGEND - 20100 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 4731994, 236600, 94640, 47320, 4968594, 4826634, 4779314, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(299, 'ML2195D', NULL, 'MOBILELEGEND - 2195 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 537400, 26870, 10748, 5374, 564270, 548148, 542774, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(300, 'ML240D', NULL, 'MOBILELEGEND - 240 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 62142, 3107, 1243, 621, 65249, 63385, 62763, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(301, 'ML250D', NULL, 'MOBILELEGEND - 250 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 67200, 3360, 1344, 672, 70560, 68544, 67872, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(302, 'ML257D', NULL, 'MOBILELEGEND - 257 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 66156, 3308, 1323, 662, 69464, 67479, 66818, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(303, 'ML284D', NULL, 'MOBILELEGEND - 284 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 73635, 3682, 1473, 736, 77317, 75108, 74371, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(304, 'ML284MY', NULL, 'Mobile Legends 284 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 70933, 3547, 1419, 709, 74480, 72352, 71642, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(305, 'ML28D', NULL, 'MOBILELEGEND - 28 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 7667, 383, 153, 77, 8050, 7820, 7744, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(306, 'ML2901D', NULL, 'MOBILELEGEND - 2901 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 694711, 34736, 13894, 6947, 729447, 708605, 701658, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(307, 'ML296D', NULL, 'MOBILELEGEND - 296 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 76463, 3823, 1529, 765, 80286, 77992, 77228, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(308, 'ML2976MY', NULL, 'Mobile Legends 2.976 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 709217, 35461, 14184, 7092, 744678, 723401, 716309, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(309, 'ML344D', NULL, 'MOBILELEGEND - 344 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 88908, 4445, 1778, 889, 93353, 90686, 89797, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(310, 'ML3688D', NULL, 'MOBILELEGEND - 3688 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 921300, 46065, 18426, 9213, 967365, 939726, 930513, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(311, 'ML429D', NULL, 'MOBILELEGEND - 429 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 110679, 5534, 2214, 1107, 116213, 112893, 111786, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(312, 'ML429MY', NULL, 'Mobile Legends 429 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 106405, 5320, 2128, 1064, 111725, 108533, 107469, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(313, 'ML42MY', NULL, 'Mobile Legends 42 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 10667, 533, 213, 107, 11200, 10880, 10774, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(314, 'ML44D', NULL, 'MOBILELEGEND - 44 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 11503, 575, 230, 115, 12078, 11733, 11618, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(315, 'ML455MY', NULL, 'Mobile Legends 355 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 88708, 4435, 1774, 887, 93143, 90482, 89595, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(316, 'ML4830D', NULL, 'MOBILELEGEND - 4830 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1146581, 57329, 22932, 11466, 1203910, 1169513, 1158047, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(317, 'ML500D', NULL, 'MOBILELEGEND - 500 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 129250, 6463, 2585, 1293, 135713, 131835, 130543, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(318, 'ML50P5GLO', NULL, 'Mobile Legends First Top Up 50+5 Diamonds (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 10968, 548, 219, 110, 11516, 11187, 11078, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(319, 'ML514DM', NULL, 'MOBILELEGEND - 514 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 137015, 6851, 2740, 1370, 143866, 139755, 138385, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(320, 'ML5532D', NULL, 'MOBILELEGEND - 5532 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1351000, 67550, 27020, 13510, 1418550, 1378020, 1364510, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(321, 'ML59D', NULL, 'MOBILELEGEND - 59 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 15333, 767, 307, 153, 16100, 15640, 15486, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(322, 'ML5D', NULL, 'MOBILELEGEND - 5 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1426, 71, 29, 14, 1497, 1455, 1440, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(323, 'ML600DM', NULL, 'MOBILELEGEND - 600 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 151162, 7558, 3023, 1512, 158720, 154185, 152674, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(324, 'ML6238D', NULL, 'MOBILELEGEND - 6238 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1488018, 74401, 29760, 14880, 1562419, 1517778, 1502898, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(325, 'ML6840D', NULL, 'MOBILELEGEND - 6840 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1605547, 80277, 32111, 16055, 1685824, 1637658, 1621602, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(326, 'ML6KD', NULL, 'MOBILELEGEND - 6000 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1426882, 71344, 28538, 14269, 1498226, 1455420, 1441151, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(327, 'ML706D', NULL, 'MOBILELEGEND - 706 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 178200, 8910, 3564, 1782, 187110, 181764, 179982, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(328, 'ML70MY', NULL, 'Mobile Legends 70 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 17669, 883, 353, 177, 18552, 18022, 17846, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(329, 'ML716MY', NULL, 'Mobile Legends 716 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 177313, 8866, 3546, 1773, 186179, 180859, 179086, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(330, 'ML7502D', NULL, 'MOBILELEGEND - 7502 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1772775, 88639, 35456, 17728, 1861414, 1808231, 1790503, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(331, 'ML7502MY', NULL, 'Mobile Legends 7.502 Diamonds (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1769679, 88484, 35394, 17697, 1858163, 1805073, 1787376, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(332, 'ML7727D', NULL, 'MOBILELEGEND - 7727 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1827016, 91351, 36540, 18270, 1918367, 1863556, 1845286, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(333, 'ML8040D', NULL, 'MOBILELEGEND - 8040 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 1907300, 95365, 38146, 19073, 2002665, 1945446, 1926373, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(334, 'ML85D', NULL, 'MOBILELEGEND - 85 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 22036, 1102, 441, 220, 23138, 22477, 22256, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(335, 'ML878D', NULL, 'MOBILELEGEND - 878 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 219340, 10967, 4387, 2193, 230307, 223727, 221533, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(336, 'ML9288D', NULL, 'MOBILELEGEND - 9288 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 2191262, 109563, 43825, 21913, 2300825, 2235087, 2213175, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(337, 'ML963D', NULL, 'MOBILELEGEND - 963 Diamond', 'MOBILE LEGENDS', 'Umum', 'Top Up', 236448, 11822, 4729, 2364, 248270, 241177, 238812, 'no pelanggan = gabungan antara user_id dan zone_id', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(338, 'MLCPASS', NULL, 'Mobile Legends Coupon Pass', 'MOBILE LEGENDS', 'Umum', 'Top Up', 68853, 3443, 1377, 689, 72296, 70230, 69542, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(339, 'MLSTARPL', NULL, 'MOBILE LEGENDS Startlight Member Plus', 'MOBILE LEGENDS', 'Umum', 'Top Up', 189603, 9480, 3792, 1896, 199083, 193395, 191499, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(340, 'MLSTRB', NULL, 'MOBILE LEGENDS Startlight Member', 'MOBILE LEGENDS', 'Umum', 'Top Up', 77369, 3868, 1547, 774, 81237, 78916, 78143, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(341, 'MLTPASSGLO', NULL, 'Mobile Legends Twilight Pass (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 113421, 5671, 2268, 1134, 119092, 115689, 114555, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(342, 'MLTPSS', NULL, 'MOBILE LEGENDS Twilight Pass', 'MOBILE LEGENDS', 'Umum', 'Top Up', 144163, 7208, 2883, 1442, 151371, 147046, 145605, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(343, 'MONTCARD', NULL, 'Monthly Card', 'Eternal City', 'Umum', 'Top Up', 71388, 3569, 1428, 714, 74957, 72816, 72102, 'Eternal City Monthly Card', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(344, 'OH1120CT', NULL, 'Once Human 1120 Crystgin', 'Once Human', 'Umum', 'Top Up', 309074, 15454, 6181, 3091, 324528, 315255, 312165, 'Masukkan User Id, Region, dan Server.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(345, 'OH2340CT', NULL, 'Once Human 2340 Crystgin', 'Once Human', 'Umum', 'Top Up', 613610, 30681, 12272, 6136, 644291, 625882, 619746, 'Masukkan User Id, Region, dan Server.', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(346, 'OH339CT', NULL, 'Once Human 339 Crystgin', 'Once Human', 'Umum', 'Top Up', 103247, 5162, 2065, 1032, 108409, 105312, 104279, 'Masukkan User Id, Region, dan Server.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(347, 'OH3979CT', NULL, 'Once Human 3979 Crystgin', 'Once Human', 'Umum', 'Top Up', 1033898, 51695, 20678, 10339, 1085593, 1054576, 1044237, 'Masukkan User Id, Region, dan Server.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(348, 'OH62CT', NULL, 'Once Human 62 Crystgin', 'Once Human', 'Umum', 'Top Up', 20473, 1024, 409, 205, 21497, 20882, 20678, 'Masukkan User Id, Region, dan Server.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(349, 'OH8075CT', NULL, 'Once Human 8075 Crystgin', 'Once Human', 'Umum', 'Top Up', 2060491, 103025, 41210, 20605, 2163516, 2101701, 2081096, 'Masukkan User Id, Region, dan Server.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(350, 'OVO10', NULL, 'OVO 10.000', 'OVO', 'Umum', 'Top Up', 10655, 533, 213, 107, 11188, 10868, 10762, 'OVO 10.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(351, 'OVO100', NULL, 'OVO 100.000', 'OVO', 'Umum', 'Top Up', 100575, 5029, 2012, 1006, 105604, 102587, 101581, 'OVO 100.000', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(352, 'OVO15', NULL, 'OVO 15.000', 'OVO', 'Umum', 'Top Up', 15660, 783, 313, 157, 16443, 15973, 15817, 'OVO 15.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(353, 'OVO20', NULL, 'OVO 20.000', 'OVO', 'Umum', 'Top Up', 20005, 1000, 400, 200, 21005, 20405, 20205, 'OVO 20.000', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(354, 'OVO25', NULL, 'OVO 25.000', 'OVO', 'Umum', 'Top Up', 25340, 1267, 507, 253, 26607, 25847, 25593, 'OVO 25.000', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(355, 'OVO50', NULL, 'OVO 50.000', 'OVO', 'Umum', 'Top Up', 49224, 2461, 984, 492, 51685, 50208, 49716, 'OVO 50.000', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(356, 'OVO80', NULL, 'OVO 80.000', 'OVO', 'Umum', 'Top Up', 79265, 3963, 1585, 793, 83228, 80850, 80058, 'OVO 80.000', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(357, 'PBCASH12', NULL, '1.200 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 9425, 471, 189, 94, 9896, 9614, 9519, '1200 Point Blank Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(358, 'PBCASH120', NULL, '12.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 87591, 4380, 1752, 876, 91971, 89343, 88467, '12000 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(359, 'PBCASH24', NULL, '2.400 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 17523, 876, 350, 175, 18399, 17873, 17698, '2400 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(360, 'PBCASH240', NULL, '24.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 175156, 8758, 3503, 1752, 183914, 178659, 176908, '24000 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(361, 'PBCASH360', NULL, '36.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 262722, 13136, 5254, 2627, 275858, 267976, 265349, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(362, 'PBCASH60', NULL, '6.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 43808, 2190, 876, 438, 45998, 44684, 44246, '6000 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(363, 'PBCASH600', NULL, '60.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 437853, 21893, 8757, 4379, 459746, 446610, 442232, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(364, 'PLN10', NULL, 'PLN 10.000', 'PLN', 'Umum', 'Top Up', 11560, 578, 231, 116, 12138, 11791, 11676, 'masukkan nomor meter/id pelanggan', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(365, 'PLN100', NULL, 'PLN 100.000', 'PLN', 'Umum', 'Top Up', 100590, 5030, 2012, 1006, 105620, 102602, 101596, 'masukkan nomor meter/id pelanggan', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(366, 'PLN20', NULL, 'PLN 20.000', 'PLN', 'Umum', 'Top Up', 20505, 1025, 410, 205, 21530, 20915, 20710, 'masukkan nomor meter/id pelanggan', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(367, 'PLN50', NULL, 'PLN 50.000', 'PLN', 'Umum', 'Top Up', 50572, 2529, 1011, 506, 53101, 51583, 51078, 'masukkan nomor meter/id pelanggan', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(368, 'PUBG100', NULL, 'PUBG MOBILE 100 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 27022, 1351, 540, 270, 28373, 27562, 27292, 'PUBG MOBILE 100 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(369, 'PUBG125', NULL, 'PUBG MOBILE 125 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 40544, 2027, 811, 405, 42571, 41355, 40949, 'PUBG MOBILE 125 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(370, 'PUBG1250', NULL, 'PUBG MOBILE 1250 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 271692, 13585, 5434, 2717, 285277, 277126, 274409, 'PUBG MOBILE 1250 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:08', '2025-06-14 17:57:19'),
(371, 'PUBG150', NULL, 'PUBG MOBILE 150 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 40544, 2027, 811, 405, 42571, 41355, 40949, 'PUBG MOBILE 150 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(372, 'PUBG16', NULL, 'PUBG MOBILE 16 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 7995, 400, 160, 80, 8395, 8155, 8075, 'PUBG MOBILE 16 UC', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(373, 'PUBG1750', NULL, 'PUBG MOBILE 1750 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 341398, 17070, 6828, 3414, 358468, 348226, 344812, 'PUBG MOBILE 1750 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(374, 'PUBG2500', NULL, 'PUBG MOBILE 2500 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 512925, 25646, 10259, 5129, 538571, 523184, 518054, 'PUBG MOBILE 2500 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(375, 'PUBG263', NULL, 'PUBG MOBILE 263 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 67556, 3378, 1351, 676, 70934, 68907, 68232, 'PUBG MOBILE 263 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(376, 'PUBG35', NULL, 'PUBG MOBILE 35 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 13516, 676, 270, 135, 14192, 13786, 13651, 'PUBG MOBILE 35 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(377, 'PUBG350', NULL, 'PUBG MOBILE 350 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 81531, 4077, 1631, 815, 85608, 83162, 82346, 'PUBG MOBILE 350 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(378, 'PUBG3500', NULL, 'PUBG MOBILE 3500 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 682909, 34145, 13658, 6829, 717054, 696567, 689738, 'PUBG MOBILE 3500 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(379, 'PUBG3925', NULL, 'PUBG MOBILE 3925 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 709922, 35496, 14198, 7099, 745418, 724120, 717021, 'PUBG MOBILE 3925 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(380, 'PUBG4250', NULL, 'PUBG MOBILE 4250 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 777921, 38896, 15558, 7779, 816817, 793479, 785700, 'PUBG MOBILE 4250 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(381, 'PUBG50', NULL, 'PUBG MOBILE 50 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 13516, 676, 270, 135, 14192, 13786, 13651, 'PUBG MOBILE 50 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(382, 'PUBG500', NULL, 'PUBG MOBILE 500 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 108543, 5427, 2171, 1085, 113970, 110714, 109628, 'PUBG MOBILE 500 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(383, 'PUBG5000', NULL, 'PUBG MOBILE 5000 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 927564, 46378, 18551, 9276, 973942, 946115, 936840, 'PUBG MOBILE 5000 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(384, 'PUBG70', NULL, 'PUBG MOBILE 70 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 19994, 1000, 400, 200, 20994, 20394, 20194, 'PUBG MOBILE 70 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(385, 'PUBG700', NULL, 'PUBG MOBILE 700 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 149667, 7483, 2993, 1497, 157150, 152660, 151164, 'PUBG MOBILE 700 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(386, 'PUBG7000', NULL, 'PUBG MOBILE 7000 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 1365934, 68297, 27319, 13659, 1434231, 1393253, 1379593, 'PUBG MOBILE 7000 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(387, 'PUBG825', NULL, 'PUBG MOBILE 825 UC', 'PUBG MOBILE', 'Umum', 'Top Up', 193025, 9651, 3861, 1930, 202676, 196886, 194955, 'PUBG MOBILE 825 UC', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(388, 'PUBGEPP', NULL, 'Pubg Elite Pass Plus', 'PUBG MOBILE', 'Umum', 'Top Up', 357851, 17893, 7157, 3579, 375744, 365008, 361430, 'Kartu Upgrade Elite Pass Plus + Bonus', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(389, 'PUBGRP', NULL, 'Pubg Royale Pass', 'PUBG MOBILE', 'Umum', 'Top Up', 140163, 7008, 2803, 1402, 147171, 142966, 141565, 'Kartu Upgrade Royal Pass + Bonus', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(390, 'R100G', NULL, 'Razer Gold 100.000', 'Razer Gold', 'Umum', 'Top Up', 94495, 4725, 1890, 945, 99220, 96385, 95440, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(391, 'R10G', NULL, 'Razer Gold 10.000', 'Razer Gold', 'Umum', 'Top Up', 9499, 475, 190, 95, 9974, 9689, 9594, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(392, 'R200G', NULL, 'Razer Gold 200.000', 'Razer Gold', 'Umum', 'Top Up', 189905, 9495, 3798, 1899, 199400, 193703, 191804, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(393, 'R20G', NULL, 'Razer Gold 20.000', 'Razer Gold', 'Umum', 'Top Up', 18998, 950, 380, 190, 19948, 19378, 19188, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(394, 'R5000G', NULL, 'Razer Gold 500.000', 'Razer Gold', 'Umum', 'Top Up', 474725, 23736, 9495, 4747, 498461, 484220, 479472, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(395, 'R50G', NULL, 'Razer Gold 50.000', 'Razer Gold', 'Umum', 'Top Up', 47495, 2375, 950, 475, 49870, 48445, 47970, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(396, 'SAINT1800', NULL, 'Saint Seiya 1800 Coupons', 'Saint Seiya', 'Umum', 'Top Up', 364145, 18207, 7283, 3641, 382352, 371428, 367786, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(397, 'SAINT2700', NULL, 'Saint Seiya 2700 Coupons', 'Saint Seiya', 'Umum', 'Top Up', 560245, 28012, 11205, 5602, 588257, 571450, 565847, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(398, 'SAINT450', NULL, 'Saint Seiya 450 Coupons', 'Saint Seiya', 'Umum', 'Top Up', 111945, 5597, 2239, 1119, 117542, 114184, 113064, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(399, 'SAINT5850', NULL, 'Saint Seiya 5850 Coupons', 'Saint Seiya', 'Umum', 'Top Up', 1120445, 56022, 22409, 11204, 1176467, 1142854, 1131649, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(400, 'SAINT900', NULL, 'Saint Seiya 900 Coupons', 'Saint Seiya', 'Umum', 'Top Up', 224046, 11202, 4481, 2240, 235248, 228527, 226286, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(401, 'SMAN1368', NULL, 'Sausage Man 1368 Candies', 'Sausage Man', 'Umum', 'Top Up', 237594, 11880, 4752, 2376, 249474, 242346, 239970, 'Masukkan User ID', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(402, 'SMAN180', NULL, 'Sausage Man 180 Candies', 'Sausage Man', 'Umum', 'Top Up', 36069, 1803, 721, 361, 37872, 36790, 36430, 'Masukkan User ID', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(403, 'SMAN2118', NULL, 'Sausage Man 2118 Candies', 'Sausage Man', 'Umum', 'Top Up', 352172, 17609, 7043, 3522, 369781, 359215, 355694, 'Masukkan User ID', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(404, 'SMAN316', NULL, 'Sausage Man 316 Candies', 'Sausage Man', 'Umum', 'Top Up', 61018, 3051, 1220, 610, 64069, 62238, 61628, 'Masukkan User ID', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(405, 'SMAN3548', NULL, 'Sausage Man 3548 Candies', 'Sausage Man', 'Umum', 'Top Up', 592103, 29605, 11842, 5921, 621708, 603945, 598024, 'Masukkan User ID', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(406, 'SMAN60', NULL, 'Sausage Man 60 Candies', 'Sausage Man', 'Umum', 'Top Up', 11846, 592, 237, 118, 12438, 12083, 11964, 'Masukkan User ID', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(407, 'SMAN718', NULL, 'Sausage Man 718 Candies', 'Sausage Man', 'Umum', 'Top Up', 117959, 5898, 2359, 1180, 123857, 120318, 119139, 'Masukkan User ID', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(408, 'SMRT10', NULL, 'Smartfren 10.000', 'SMARTFREN', 'Umum', 'Top Up', 9420, 471, 188, 94, 9891, 9608, 9514, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(409, 'SMRT100', NULL, 'Smartfren 100.000', 'SMARTFREN', 'Umum', 'Top Up', 95695, 4785, 1914, 957, 100480, 97609, 96652, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(410, 'SMRT20', NULL, 'Smartfren 20.000', 'SMARTFREN', 'Umum', 'Top Up', 19425, 971, 389, 194, 20396, 19814, 19619, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(411, 'SMRT30', NULL, 'Smartfren 30.000', 'SMARTFREN', 'Umum', 'Top Up', 29135, 1457, 583, 291, 30592, 29718, 29426, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(412, 'SMRT40', NULL, 'Smartfren 40.000', 'SMARTFREN', 'Umum', 'Top Up', 38865, 1943, 777, 389, 40808, 39642, 39254, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(413, 'SMRT50', NULL, 'Smartfren 50.000', 'SMARTFREN', 'Umum', 'Top Up', 47980, 2399, 960, 480, 50379, 48940, 48460, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(414, 'SWC120K', NULL, 'Steam Wallet Code Rp 120.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 116691, 5835, 2334, 1167, 122526, 119025, 117858, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(415, 'SWC12K', NULL, 'Steam Wallet Code Rp 12.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 12067, 603, 241, 121, 12670, 12308, 12188, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(416, 'SWC250K', NULL, 'Steam Wallet Code Rp 250.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 247524, 12376, 4950, 2475, 259900, 252474, 249999, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(417, 'SWC400K', NULL, 'Steam Wallet Code Rp 400.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 395752, 19788, 7915, 3958, 415540, 403667, 399710, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(418, 'SWC45K', NULL, 'Steam Wallet Code Rp 45.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 44468, 2223, 889, 445, 46691, 45357, 44913, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(419, 'SWC600K', NULL, 'Steam Wallet Code Rp 600.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 600035, 30002, 12001, 6000, 630037, 612036, 606035, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(420, 'SWC60K', NULL, 'Steam Wallet Code Rp 60.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 59442, 2972, 1189, 594, 62414, 60631, 60036, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(421, 'SWC6K', NULL, 'Steam Wallet Code Rp 6.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 7380, 369, 148, 74, 7749, 7528, 7454, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(422, 'SWC90K', NULL, 'Steam Wallet Code Rp 90.000', 'Steam Wallet (IDR)', 'Umum', 'Top Up', 87444, 4372, 1749, 874, 91816, 89193, 88318, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(423, 'TOFAP', NULL, 'Tower of Fantasy Adventure Pack', 'Tower of Fantasy', 'Umum', 'Top Up', 60150, 3008, 1203, 602, 63158, 61353, 60752, 'masukkan userid dan server', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19');
INSERT INTO `products` (`id`, `code`, `images`, `title`, `brand`, `type`, `category`, `seller_price`, `profit`, `profit_gold`, `profit_platinum`, `selling_price`, `selling_price_gold`, `selling_price_platinum`, `description`, `type_transaction`, `provider`, `status`, `created_at`, `updated_at`) VALUES
(424, 'TOFBP', NULL, 'Tower of Fantasy Basic Pass', 'Tower of Fantasy', 'Umum', 'Top Up', 120000, 6000, 2400, 1200, 126000, 122400, 121200, 'masukkan userid dan server', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(425, 'TOFCES', NULL, 'Tower of Fantasy Collectors Edition Pass', 'Tower of Fantasy', 'Umum', 'Top Up', 242000, 12100, 4840, 2420, 254100, 246840, 244420, 'masukkan userid dan server', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(426, 'TOFMP', NULL, 'Tower of Fantasy Monthly Pass', 'Tower of Fantasy', 'Umum', 'Top Up', 60150, 3008, 1203, 602, 63158, 61353, 60752, 'masukkan userid dan server', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(427, 'TOFRS', NULL, 'Tower of Fantasy Rookie Supplies', 'Tower of Fantasy', 'Umum', 'Top Up', 12000, 600, 240, 120, 12600, 12240, 12120, 'masukkan userid dan server', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(428, 'TOFUP', NULL, 'Tower of Fantasy Upgrade Pass', 'Tower of Fantasy', 'Umum', 'Top Up', 133000, 6650, 2660, 1330, 139650, 135660, 134330, 'masukkan userid dan server', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(429, 'TPASSMY', NULL, 'Mobile Legends Twilight Pass (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 152665, 7633, 3053, 1527, 160298, 155718, 154192, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(430, 'TPASSPH', NULL, 'Mobile Legends Twilight Pass (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 136788, 6839, 2736, 1368, 143627, 139524, 138156, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(431, 'TREE10', NULL, 'Three 10.000', 'TRI', 'Umum', 'Top Up', 11375, 569, 228, 114, 11944, 11603, 11489, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(432, 'TREE100', NULL, 'Three 100.000', 'TRI', 'Umum', 'Top Up', 97801, 4890, 1956, 978, 102691, 99757, 98779, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(433, 'TREE20', NULL, 'Three 20.000', 'TRI', 'Umum', 'Top Up', 20716, 1036, 414, 207, 21752, 21130, 20923, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(434, 'TREE30', NULL, 'Three 30.000', 'TRI', 'Umum', 'Top Up', 30699, 1535, 614, 307, 32234, 31313, 31006, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(435, 'TREE40', NULL, 'Three 40.000', 'TRI', 'Umum', 'Top Up', 39451, 1973, 789, 395, 41424, 40240, 39846, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(436, 'TREE50', NULL, 'Three 50.000', 'TRI', 'Umum', 'Top Up', 49833, 2492, 997, 498, 52325, 50830, 50331, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(437, 'TSEL10', NULL, 'Telkomsel 10.000', 'TELKOMSEL', 'Umum', 'Top Up', 10145, 507, 203, 101, 10652, 10348, 10246, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(438, 'TSEL100', NULL, 'Telkomsel 100.000', 'TELKOMSEL', 'Umum', 'Top Up', 97935, 4897, 1959, 979, 102832, 99894, 98914, 'Reguler', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(439, 'TSEL15', NULL, 'Telkomsel 15.000', 'TELKOMSEL', 'Umum', 'Top Up', 14815, 741, 296, 148, 15556, 15111, 14963, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(440, 'TSEL2', NULL, 'Telkomsel 2.000', 'TELKOMSEL', 'Umum', 'Top Up', 3000, 150, 60, 30, 3150, 3060, 3030, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(441, 'TSEL20', NULL, 'Telkomsel 20.000', 'TELKOMSEL', 'Umum', 'Top Up', 19885, 994, 398, 199, 20879, 20283, 20084, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(442, 'TSEL25', NULL, 'Telkomsel 25.000', 'TELKOMSEL', 'Umum', 'Top Up', 23500, 1175, 470, 235, 24675, 23970, 23735, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(443, 'TSEL30', NULL, 'Telkomsel 30.000', 'TELKOMSEL', 'Umum', 'Top Up', 29575, 1479, 592, 296, 31054, 30167, 29871, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(444, 'TSEL35', NULL, 'Telkomsel 35.000', 'TELKOMSEL', 'Umum', 'Top Up', 34650, 1733, 693, 347, 36383, 35343, 34997, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(445, 'TSEL40', NULL, 'Telkomsel 40.000', 'TELKOMSEL', 'Umum', 'Top Up', 39125, 1956, 783, 391, 41081, 39908, 39516, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(446, 'TSEL5', NULL, 'Telkomsel 5.000', 'TELKOMSEL', 'Umum', 'Top Up', 5185, 259, 104, 52, 5444, 5289, 5237, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(447, 'TSEL50', NULL, 'Telkomsel 50.000', 'TELKOMSEL', 'Umum', 'Top Up', 49825, 2491, 997, 498, 52316, 50822, 50323, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(448, 'TSEL75', NULL, 'Telkomsel 75.000', 'TELKOMSEL', 'Umum', 'Top Up', 74755, 3738, 1495, 748, 78493, 76250, 75503, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(449, 'VGS165', NULL, 'Voucher Garena 165 Shell', 'GARENA', 'Umum', 'Top Up', 45475, 2274, 910, 455, 47749, 46385, 45930, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(450, 'VGS33', NULL, 'Voucher Garena 33 Shell', 'GARENA', 'Umum', 'Top Up', 9235, 462, 185, 92, 9697, 9420, 9327, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(451, 'VGS330', NULL, 'Voucher Garena 330 Shell', 'GARENA', 'Umum', 'Top Up', 91225, 4561, 1825, 912, 95786, 93050, 92137, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(452, 'VGS66', NULL, 'Voucher Garena 66 Shell', 'GARENA', 'Umum', 'Top Up', 18310, 916, 366, 183, 19226, 18676, 18493, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(453, 'VPBC12', NULL, 'Voucher 1.200 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 8885, 444, 178, 89, 9329, 9063, 8974, 'Voucher 1200 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(454, 'VPBC120', NULL, 'Voucher 12.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 89225, 4461, 1785, 892, 93686, 91010, 90117, 'Voucher 12000 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(455, 'VPBC24', NULL, 'Voucher 2.400 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 17786, 889, 356, 178, 18675, 18142, 17964, 'Voucher 2400 PB Cash', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(456, 'VPBC240', NULL, 'Voucher 24.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 177780, 8889, 3556, 1778, 186669, 181336, 179558, 'Voucher 24000 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(457, 'VPBC360', NULL, 'Voucher 36.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 266660, 13333, 5333, 2667, 279993, 271993, 269327, 'Voucher 36000 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(458, 'VPBC600', NULL, 'Voucher 60.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 444420, 22221, 8888, 4444, 466641, 453308, 448864, 'Voucher 60000 PB Cash', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:19'),
(459, 'VPBC6K', NULL, 'Voucher 6.000 PB Cash', 'POINT BLANK', 'Umum', 'Top Up', 44465, 2223, 889, 445, 46688, 45354, 44910, 'Voucher 6000 PB Cash', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(460, 'VPSN100', NULL, 'Voucher Playstation Rp 100.000', 'PLAYSTATION', 'Umum', 'Top Up', 91279, 4564, 1826, 913, 95843, 93105, 92192, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(461, 'VPSN200', NULL, 'Voucher Playstation Rp 200.000', 'PLAYSTATION', 'Umum', 'Top Up', 182533, 9127, 3651, 1825, 191660, 186184, 184358, 'Voucher Playstation Rp 200.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(462, 'VPSN300', NULL, 'Voucher Playstation Rp 300.000', 'PLAYSTATION', 'Umum', 'Top Up', 280371, 14019, 5607, 2804, 294390, 285978, 283175, 'Voucher Playstation Rp 300.000', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(463, 'VPSN400', NULL, 'Voucher Playstation Rp 400.000', 'PLAYSTATION', 'Umum', 'Top Up', 470880, 23544, 9418, 4709, 494424, 480298, 475589, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(464, 'VPSN600', NULL, 'Voucher Playstation Rp 600.000', 'PLAYSTATION', 'Umum', 'Top Up', 564589, 28229, 11292, 5646, 592818, 575881, 570235, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(465, 'WDP1', 'product/01JXN80RX74T62QZPCY18SX5SM.webp', 'MOBILE LEGENDS Weekly Diamond Pass', 'MOBILE LEGENDS', 'Umum', '1', 25999, 1300, 520, 260, 27299, 26519, 26259, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(466, 'WDP2XD', 'product/01JXN83J4ENS4WEPK9Q5Q4CSXF.webp', 'MOBILE LEGENDS Weekly Diamond Pass 2x', 'MOBILE LEGENDS', 'Umum', '1', 53000, 2650, 1060, 530, 55650, 54060, 53530, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(467, 'WDP3XD', 'product/01JXN83G2GCTEFBJG81N5464T3.webp', 'MOBILE LEGENDS Weekly Diamond Pass 3x', 'MOBILE LEGENDS', 'Umum', '1', 79438, 3972, 1589, 794, 83410, 81027, 80232, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(468, 'WDP4X', 'product/01JXN83TE001XHXQXKKTB896N8.webp', 'MOBILE LEGENDS Weekly Diamond Pass 4x', 'MOBILE LEGENDS', 'Umum', '1', 105422, 5271, 2108, 1054, 110693, 107530, 106476, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(469, 'WDP5XD', 'product/01JXN821YDM8BZ9B0K5MESQ6CY.webp', 'MOBILE LEGENDS Weekly Diamond Pass 5x', 'MOBILE LEGENDS', 'Umum', '1', 133429, 6671, 2669, 1334, 140100, 136098, 134763, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(470, 'WDPBR', NULL, 'Mobile Legends Weekly Diamond Pass (Brazil)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 19659, 983, 393, 197, 20642, 20052, 19856, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(471, 'WDPGLO', NULL, 'Mobile Legends Weekly Diamond Pass (Global)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 21679, 1084, 434, 217, 22763, 22113, 21896, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(472, 'WDPMY', NULL, 'Mobile Legends Weekly Diamond Pass (Malaysia)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 30591, 1530, 612, 306, 32121, 31203, 30897, '-', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(473, 'WDPPH', 'product/01JXB0D58QK1PM6G1RS7BEXMT5.webp', 'Mobile Legends Weekly Diamond Pass (Filipina)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 24063, 1203, 481, 241, 25266, 24544, 24304, 'GASS', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(474, 'WDPSGP', NULL, 'Mobile Legends Weekly Diamond Pass (Singapore)', 'MOBILE LEGENDS', 'Umum', 'Top Up', 30480, 1524, 610, 305, 32004, 31090, 30785, '-', 'otomatis', 'Digiflazz', 0, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(475, 'WFIID1H', NULL, 'Akses wifi.id 1 hari', 'WIFI ID', 'Umum', 'Top Up', 3605, 180, 72, 36, 3785, 3677, 3641, '6 Jam untuk Sumatera, Jawa, Balinusa. 4 jam untuk Kalimantan dan Sulawesi. 2 Jam untuk Maluku dan Papua. NB : Pelanggan akan terima notif sms berupa USER dan PASS dari Telkom', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(476, 'WFIID30H', NULL, 'Akses wifi.id 30 hari', 'WIFI ID', 'Umum', 'Top Up', 35502, 1775, 710, 355, 37277, 36212, 35857, 'NB : Pelanggan akan terima notif sms berupa USER dan PASS dari Telkom', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(477, 'WFIID7H', NULL, 'Akses wifi.id 7 hari', 'WIFI ID', 'Umum', 'Top Up', 14262, 713, 285, 143, 14975, 14547, 14405, 'NB : Pelanggan akan terima notif sms berupa USER dan PASS dari Telkom', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(478, 'XL10', NULL, 'Xl 10.000', 'XL', 'Umum', 'Top Up', 10855, 543, 217, 109, 11398, 11072, 10964, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(479, 'XL100', NULL, 'Xl 100.000', 'XL', 'Umum', 'Top Up', 99465, 4973, 1989, 995, 104438, 101454, 100460, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(480, 'XL20', NULL, 'Xl 20.000', 'XL', 'Umum', 'Top Up', 21010, 1051, 420, 210, 22061, 21430, 21220, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(481, 'XL30', NULL, 'XL 30.000', 'XL', 'Umum', 'Top Up', 29975, 1499, 600, 300, 31474, 30575, 30275, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(482, 'XL50', NULL, 'Xl 50.000', 'XL', 'Umum', 'Top Up', 49975, 2499, 1000, 500, 52474, 50975, 50475, 'Reguler', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(483, 'ZZZ1980M', NULL, 'Zenless Zone Zero 1.980 Monochrome', 'Zenless Zone Zero', 'Umum', 'Top Up', 404278, 20214, 8086, 4043, 424492, 412364, 408321, 'Masukkan User ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(484, 'ZZZ300M', NULL, 'Zenless Zone Zero 300 Monochrome', 'Zenless Zone Zero', 'Umum', 'Top Up', 61966, 3098, 1239, 620, 65064, 63205, 62586, 'Masukkan User ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(485, 'ZZZ3280M', NULL, 'Zenless Zone Zero 3.280 Monochrome', 'Zenless Zone Zero', 'Umum', 'Top Up', 622131, 31107, 12443, 6221, 653238, 634574, 628352, 'Masukkan User ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(486, 'ZZZ60M', NULL, 'Zenless Zone Zero 60 Monochrome', 'Zenless Zone Zero', 'Umum', 'Top Up', 12506, 625, 250, 125, 13131, 12756, 12631, 'Masukkan User ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(487, 'ZZZ6480M', NULL, 'Zenless Zone Zero 6.480 Monochrome', 'Zenless Zone Zero', 'Umum', 'Top Up', 1244544, 62227, 24891, 12445, 1306771, 1269435, 1256989, 'Masukkan User ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(488, 'ZZZ980M', NULL, 'Zenless Zone Zero 980 Monochrome', 'Zenless Zone Zero', 'Umum', 'Top Up', 186426, 9321, 3729, 1864, 195747, 190155, 188290, 'Masukkan User ID', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20'),
(489, 'ZZZIKM', NULL, 'Zenless Zone Zero Inter-Knot Membership', 'Zenless Zone Zero', 'Umum', 'Top Up', 61966, 3098, 1239, 620, 65064, 63205, 62586, 'Masukkan User ID.', 'otomatis', 'Digiflazz', 1, '2025-06-09 18:41:09', '2025-06-14 17:57:20');

-- --------------------------------------------------------

--
-- Table structure for table `product_categories`
--

CREATE TABLE `product_categories` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `game` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_categories`
--

INSERT INTO `product_categories` (`id`, `title`, `logo`, `game`, `created_at`, `updated_at`) VALUES
(1, 'Special Items', 'product/category/01JXN6MHBY180BNW9TFAND46DZ.webp', 'Mobile Legends', '2025-06-09 18:46:08', '2025-06-13 17:50:38'),
(2, 'Top Up Instan', 'product/category/01JXN6S2QX0GMD1T3RBGV1WCJ5.webp', 'Mobile Legends', '2025-06-13 17:53:07', '2025-06-13 17:53:07');

-- --------------------------------------------------------

--
-- Table structure for table `product_logos`
--

CREATE TABLE `product_logos` (
  `id` bigint UNSIGNED NOT NULL,
  `brand` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_logos`
--

INSERT INTO `product_logos` (`id`, `brand`, `image`, `created_at`, `updated_at`) VALUES
(1, 'MOBILE LEGENDS', 'product/01JXAZZZFS4NM1HMBKM6X4QS1V.webp', '2025-06-09 18:42:09', '2025-06-09 18:42:09'),
(4, 'FREE FIRE', 'product/01JXQPZ5K2YH0D35K3YQWJST1W.webp', '2025-06-14 17:14:33', '2025-06-14 17:14:33');

-- --------------------------------------------------------

--
-- Table structure for table `product_promotions`
--

CREATE TABLE `product_promotions` (
  `id` bigint UNSIGNED NOT NULL,
  `product_id` bigint UNSIGNED NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `promo_price` int NOT NULL,
  `start_at` timestamp NULL DEFAULT NULL,
  `end_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `product_promotions`
--

INSERT INTO `product_promotions` (`id`, `product_id`, `title`, `promo_price`, `start_at`, `end_at`, `is_active`, `created_at`, `updated_at`) VALUES
(2, 466, 'WDPX2', 55650, '2025-06-13 18:19:17', '2025-06-14 18:19:21', 1, '2025-06-13 18:19:26', '2025-06-13 18:19:26'),
(4, 465, 'WDPX1', 26000, '2025-06-13 18:22:49', '2025-06-14 18:23:00', 1, '2025-06-13 18:23:15', '2025-06-13 18:23:15');

-- --------------------------------------------------------

--
-- Table structure for table `profits`
--

CREATE TABLE `profits` (
  `id` bigint UNSIGNED NOT NULL,
  `game_id` bigint UNSIGNED NOT NULL,
  `profit_percentage` decimal(5,2) NOT NULL,
  `profit_gold_percentage` decimal(5,2) DEFAULT NULL,
  `profit_platinum_percentage` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `promos`
--

CREATE TABLE `promos` (
  `id` bigint UNSIGNED NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `image_url` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `link` varchar(191) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `start_at` timestamp NULL DEFAULT NULL,
  `end_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('JCvypiiTHTnBrgh5fxlX5bbboT3cRPyrsxHupQIa', 1, '180.241.52.91', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/137.0.0.0 Safari/537.36', 'YTo3OntzOjY6Il90b2tlbiI7czo0MDoiREdyOENvdFZYQkJwUGFtclU5NmxzdjY5dFoxQ3ZZMXkyM0tjQVk1eiI7czozOiJ1cmwiO2E6MDp7fXM6OToiX3ByZXZpb3VzIjthOjE6e3M6MzoidXJsIjtzOjU3OiJodHRwczovL2FwaS5raXRha2l0YS53ZWIuaWQvYWRtaW4vcGF5bWVudC1tZXRob2RzLzEzL2VkaXQiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjYwOiIkMnkkMTIkLnhrOFh2cVlQajYwdndCdEhSQVhULnUwaG9BcmxHVlNFMDZ6bUtqQnNTeC5WVzlTQmlvUS4iO3M6ODoiZmlsYW1lbnQiO2E6MDp7fX0=', 1749931551);

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` bigint UNSIGNED NOT NULL,
  `key` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `key`, `value`, `created_at`, `updated_at`) VALUES
(1, 'general.title', '\"NVDSTORE INDONESIA\"', '2025-06-09 11:39:14', '2025-06-09 11:39:14'),
(2, 'general.logo', '\"logo\\/01JXAH0SMDGKXWM7RKQ4GV6A01.gif\"', '2025-06-09 11:39:14', '2025-06-09 14:20:27'),
(3, 'general.favicon', '\"favicon\\/01JXAH0SMGC2M7E6YPADHN3N6P.png\"', '2025-06-09 11:39:14', '2025-06-09 14:20:27'),
(4, 'seo.title', '\"NVDSTORE INDONESIA | Top Up Game Murah, Cepat & Aman 24 Jam\"', '2025-06-09 11:39:14', '2025-06-09 18:07:39'),
(5, 'seo.description', '\"NVDSTORE INDONESIA menyediakan layanan top up game dan voucher digital terlengkap, cepat, aman, buka 24 jam, dengan metode pembayaran terlengkap di Indonesia.\"', '2025-06-09 11:39:14', '2025-06-09 18:07:39'),
(6, 'seo.keywords', '\"top up game murah, nvdstore, top up game 24 jam, beli voucher game, top up mobile legends, top up pubg, top up ff, top up valorant, top up cepat dan aman\\n\"', '2025-06-09 11:39:14', '2025-06-09 18:07:39'),
(7, 'sosmed.fb', '\"anaksmc\"', '2025-06-09 11:39:14', '2025-06-09 11:39:14'),
(8, 'sosmed.ig', '\"anaksmc\"', '2025-06-09 11:39:14', '2025-06-09 11:39:14'),
(9, 'sosmed.wa', '\"6282277113307\"', '2025-06-09 11:39:14', '2025-06-09 11:39:14'),
(10, 'digi.username', '\"koyemoo0N4aW\"', '2025-06-09 11:39:14', '2025-06-09 18:39:52'),
(11, 'digi.apikey', '\"f6919d3c-4881-110594-5cfe-bb15-b1452d3ac496\"', '2025-06-09 11:39:14', '2025-06-09 18:39:52'),
(12, 'digi.secret', '\"NVDSTORE\"', '2025-06-09 11:39:14', '2025-06-09 18:39:52'),
(13, 'digi.profit', '\"5\"', '2025-06-09 11:39:14', '2025-06-09 18:39:52'),
(14, 'digi.profit_gold', '\"2\"', '2025-06-09 11:39:14', '2025-06-09 18:39:52'),
(15, 'digi.profit_platinum', '\"1\"', '2025-06-09 11:39:14', '2025-06-09 18:39:52'),
(16, 'tripay.merchant', '\"T19761\"', '2025-06-09 11:39:14', '2025-06-14 19:52:05'),
(17, 'tripay.apikey', '\"Fk7jMwoS6RFWCjvi4qJsIZw7buseUTFcDNKXF1uU\"', '2025-06-09 11:39:14', '2025-06-14 19:52:05'),
(18, 'tripay.privatekey', '\"3Z7Vn-rJBXy-0zgEP-ET9Cd-H9Xia\"', '2025-06-09 11:39:14', '2025-06-14 19:52:05'),
(19, 'duitku.merchant', NULL, '2025-06-09 11:39:14', '2025-06-09 11:39:14'),
(20, 'duitku.apikey', NULL, '2025-06-09 11:39:14', '2025-06-09 11:39:14'),
(21, 'fonnte.token', NULL, '2025-06-09 11:39:14', '2025-06-09 11:39:14');

-- --------------------------------------------------------

--
-- Table structure for table `sliders`
--

CREATE TABLE `sliders` (
  `id` bigint UNSIGNED NOT NULL,
  `images` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sliders`
--

INSERT INTO `sliders` (`id`, `images`, `title`, `created_at`, `updated_at`) VALUES
(1, 'slider/01JXACCEFQQNRM3SBX6QJ7X5D9.jpg', 'JASA TOPUP', '2025-06-09 12:59:26', '2025-06-09 12:59:26'),
(2, 'slider/01JXB0QF0AYZ92NXPHMBW5C33Q.jpg', 'GAS', '2025-06-09 18:54:59', '2025-06-09 18:54:59');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `saldo` bigint NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `role`, `saldo`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'admin@admin.com', 'admin', 0, '2025-06-08 18:43:43', '$2y$12$.xk8XvqYPj60vwBtHRAXT.u0hoArlGVSE06zmKjBsSx.VW9SBioQ.', 'GtcSgP3SirpVx2QYYXB4U97RaFez5FC36Fbnp9NTDOXZU3NltTkDjPQgias3', '2025-06-08 18:43:43', '2025-06-08 18:43:43'),
(2, 'Ridho DL', 'smcridho@gmail.com', 'user', 0, NULL, '$2y$12$jUCwT7XtbhJ170MQS/dype5Us/X0u8r9Mk3CmukzpkmZ6eGWhOMrq', NULL, '2025-06-09 15:31:09', '2025-06-09 15:31:09'),
(3, 'jhon damanik', 'jhondamanik05@gmail.com', 'user', 0, NULL, '$2y$12$7dotAgeH3MlS89Qs2dLGmOTW5OWlWtpL4czkmaM7hcD672XZloQyW', NULL, '2025-06-09 17:14:52', '2025-06-09 17:14:52');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blogs`
--
ALTER TABLE `blogs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `blogs_slug_unique` (`slug`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `games`
--
ALTER TABLE `games`
  ADD PRIMARY KEY (`id`),
  ADD KEY `category` (`category_id`);

--
-- Indexes for table `game_accounts`
--
ALTER TABLE `game_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `game_accounts_code_account_unique` (`code_account`);

--
-- Indexes for table `game_configurations`
--
ALTER TABLE `game_configurations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `orders_order_id_unique` (`order_id`),
  ADD KEY `orders_user_id_foreign` (`user_id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `payment_methods_code_unique` (`code`);

--
-- Indexes for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  ADD KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `products_code_unique` (`code`);

--
-- Indexes for table `product_categories`
--
ALTER TABLE `product_categories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `product_logos`
--
ALTER TABLE `product_logos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_logos_brand_unique` (`brand`);

--
-- Indexes for table `product_promotions`
--
ALTER TABLE `product_promotions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_promotions_product_id_foreign` (`product_id`);

--
-- Indexes for table `profits`
--
ALTER TABLE `profits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profits_game_id_foreign` (`game_id`);

--
-- Indexes for table `promos`
--
ALTER TABLE `promos`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `settings_key_unique` (`key`);

--
-- Indexes for table `sliders`
--
ALTER TABLE `sliders`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blogs`
--
ALTER TABLE `blogs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `games`
--
ALTER TABLE `games`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `game_accounts`
--
ALTER TABLE `game_accounts`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `game_configurations`
--
ALTER TABLE `game_configurations`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `personal_access_tokens`
--
ALTER TABLE `personal_access_tokens`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=490;

--
-- AUTO_INCREMENT for table `product_categories`
--
ALTER TABLE `product_categories`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `product_logos`
--
ALTER TABLE `product_logos`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `product_promotions`
--
ALTER TABLE `product_promotions`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `profits`
--
ALTER TABLE `profits`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `promos`
--
ALTER TABLE `promos`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `sliders`
--
ALTER TABLE `sliders`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `product_promotions`
--
ALTER TABLE `product_promotions`
  ADD CONSTRAINT `product_promotions_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
