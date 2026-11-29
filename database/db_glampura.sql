-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Waktu pembuatan: 27 Nov 2026 pada 06.41
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_glampura`
--

DELIMITER $$
--
-- Prosedur
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_check_in` (IN `p_booking` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED)   BEGIN
 DECLARE v_branch BIGINT UNSIGNED; DECLARE v_status VARCHAR(30); DECLARE v_in DATE; DECLARE v_stay BIGINT UNSIGNED;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT b.status,b.check_in,r.branch_id INTO v_status,v_in,v_branch FROM bookings b JOIN room_types r ON r.id=b.room_type_id WHERE b.id=p_booking FOR UPDATE;
 IF v_status IS NULL OR v_status<>'confirmed' OR v_in<>CURDATE() OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND (role='admin' OR (role='staff' AND branch_id=v_branch))) OR EXISTS(SELECT 1 FROM cancellation_requests WHERE booking_id=p_booking AND status='pending') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Check-in tidak dapat diproses'; END IF;
 INSERT INTO stays(booking_id,checked_in_by) VALUES(p_booking,p_actor);
 SET v_stay=LAST_INSERT_ID();
 INSERT INTO stay_checklists(stay_id,stage,item_name) VALUES
 (v_stay,'check_in','Kebersihan kamar'),(v_stay,'check_in','Kondisi fasilitas'),(v_stay,'check_in','Penyerahan kunci'),(v_stay,'check_out','Pengembalian kunci'),(v_stay,'check_out','Pemeriksaan kamar');
 UPDATE bookings SET status='checked_in' WHERE id=p_booking;
 INSERT INTO activity_logs(user_id,action,entity,entity_id) VALUES(p_actor,'check_in','bookings',p_booking);
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_check_out` (IN `p_booking` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED, IN `p_notes` TEXT)   BEGIN
 DECLARE v_branch BIGINT UNSIGNED; DECLARE v_status VARCHAR(30); DECLARE v_out DATE;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT b.status,b.check_out,r.branch_id INTO v_status,v_out,v_branch FROM bookings b JOIN room_types r ON r.id=b.room_type_id WHERE b.id=p_booking FOR UPDATE;
 IF v_status IS NULL OR v_status<>'checked_in' OR v_out<>CURDATE() OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND (role='admin' OR (role='staff' AND branch_id=v_branch))) OR EXISTS(SELECT 1 FROM stay_checklists sc JOIN stays s ON s.id=sc.stay_id WHERE s.booking_id=p_booking AND sc.is_checked=0) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Check-out tidak dapat diproses'; END IF;
 UPDATE stays SET checked_out_by=p_actor,checked_out_at=NOW(),notes=p_notes WHERE booking_id=p_booking AND checked_out_at IS NULL;
 IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Catatan menginap tidak valid'; END IF;
 UPDATE bookings SET status='completed' WHERE id=p_booking;
 INSERT INTO activity_logs(user_id,action,entity,entity_id,description) VALUES(p_actor,'check_out','bookings',p_booking,p_notes);
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_complete_dummy_refund` (IN `p_request` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED, IN `p_notes` TEXT)   BEGIN
 DECLARE v_branch BIGINT UNSIGNED; DECLARE v_status,v_refund VARCHAR(30);
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT r.branch_id,c.status,c.refund_status INTO v_branch,v_status,v_refund FROM cancellation_requests c JOIN bookings b ON b.id=c.booking_id JOIN room_types r ON r.id=b.room_type_id WHERE c.id=p_request FOR UPDATE;
 IF v_status IS NULL OR v_status<>'approved' OR v_refund<>'pending' OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND (role='admin' OR (role='staff' AND branch_id=v_branch))) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Refund tidak dapat diproses'; END IF;
 UPDATE cancellation_requests SET refund_status='completed',refund_notes=p_notes,refunded_at=NOW() WHERE id=p_request;
 INSERT INTO activity_logs(user_id,action,entity,entity_id,description) VALUES(p_actor,'complete_dummy_refund','cancellation_requests',p_request,p_notes);
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_confirm_dummy_payment` (IN `p_booking` BIGINT UNSIGNED, IN `p_user` BIGINT UNSIGNED, IN `p_method` VARCHAR(50))   BEGIN
 DECLARE v_room,v_lock,v_owner BIGINT UNSIGNED; DECLARE v_status VARCHAR(30); DECLARE v_exp DATETIME;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT room_type_id INTO v_room FROM bookings WHERE id=p_booking;
 SELECT id INTO v_lock FROM room_types WHERE id=v_room FOR UPDATE;
 SELECT user_id,status,expires_at INTO v_owner,v_status,v_exp FROM bookings WHERE id=p_booking FOR UPDATE;
 IF v_owner IS NULL OR v_owner<>p_user OR v_status<>'pending_payment' OR v_exp<=NOW() OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_user AND is_active=1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Pembayaran tidak dapat diproses'; END IF;
 UPDATE payments SET status='paid',paid_at=NOW(),payment_method=COALESCE(NULLIF(p_method,''),'dummy') WHERE booking_id=p_booking AND status='pending';
 IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Data pembayaran tidak valid'; END IF;
 UPDATE bookings SET status='confirmed' WHERE id=p_booking;
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_create_booking` (IN `p_user` BIGINT UNSIGNED, IN `p_room` BIGINT UNSIGNED, IN `p_plan` BIGINT UNSIGNED, IN `p_in` DATE, IN `p_out` DATE, IN `p_qty` INT, IN `p_guests` INT, IN `p_name` VARCHAR(100), IN `p_email` VARCHAR(150), IN `p_phone` VARCHAR(20))   BEGIN
 DECLARE v_stock,v_capacity,v_peak,v_days INT DEFAULT 0;
 DECLARE v_price,v_fee,v_subtotal,v_total DECIMAL(12,2) DEFAULT 0;
 DECLARE v_early,v_late DECIMAL(5,2) DEFAULT 0;
 DECLARE v_active BOOLEAN DEFAULT FALSE;
 DECLARE v_branch BIGINT UNSIGNED; DECLARE v_id BIGINT UNSIGNED;
 DECLARE v_code VARCHAR(40);
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 IF p_in IS NULL OR p_out IS NULL OR p_in < CURDATE() OR DATEDIFF(p_out,p_in) NOT BETWEEN 1 AND 90 OR p_qty IS NULL OR p_qty < 1 OR p_guests IS NULL OR p_guests < 1 OR COALESCE(TRIM(p_name),'')='' OR COALESCE(TRIM(p_email),'')='' OR COALESCE(TRIM(p_phone),'')='' THEN
 SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Data reservasi tidak valid'; END IF;
 SELECT total_stock,capacity,price_per_night,is_active,branch_id INTO v_stock,v_capacity,v_price,v_active,v_branch FROM room_types WHERE id=p_room FOR UPDATE;
 IF NOT v_active OR NOT EXISTS(SELECT 1 FROM branches WHERE id=v_branch AND is_active=1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Kamar tidak aktif'; END IF;
 IF NOT EXISTS(SELECT 1 FROM users WHERE id=p_user AND role='user' AND is_active=1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='User tidak valid'; END IF;
 IF p_guests > p_qty*v_capacity THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Kapasitas tidak mencukupi'; END IF;
 WITH RECURSIVE nights AS (SELECT p_in AS night_date UNION ALL SELECT DATE_ADD(night_date,INTERVAL 1 DAY) FROM nights WHERE DATE_ADD(night_date,INTERVAL 1 DAY)<p_out), daily AS (
 SELECT n.night_date,COALESCE(SUM(b.quantity),0) AS used_units FROM nights n LEFT JOIN bookings b ON b.room_type_id=p_room AND b.check_in<=n.night_date AND b.check_out>n.night_date AND (b.status IN ('confirmed','checked_in') OR (b.status='pending_payment' AND b.expires_at>NOW())) GROUP BY n.night_date)
 SELECT COALESCE(MAX(used_units),0) INTO v_peak FROM daily;
 IF v_peak+p_qty>v_stock THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Stok tidak tersedia pada salah satu malam'; END IF;
 IF p_plan IS NOT NULL THEN
 IF NOT EXISTS(SELECT 1 FROM insurance_plans WHERE id=p_plan AND is_active=1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Asuransi tidak aktif'; END IF;
 SELECT premium,full_refund_days,early_refund_percent,late_refund_percent INTO v_fee,v_days,v_early,v_late FROM insurance_plans WHERE id=p_plan AND is_active=1;
 END IF;
 SET v_subtotal=v_price*p_qty*DATEDIFF(p_out,p_in); SET v_total=v_subtotal+v_fee;
 SET v_code=CONCAT('GLP-',REPLACE(UUID(),'-',''));
 INSERT INTO bookings (booking_code,user_id,room_type_id,insurance_plan_id,contact_name,contact_email,contact_phone,check_in,check_out,quantity,guest_count,price_per_night,subtotal,insurance_fee,refund_threshold_days,early_refund_percent,late_refund_percent,total_amount,expires_at)
 VALUES (v_code,p_user,p_room,p_plan,p_name,p_email,p_phone,p_in,p_out,p_qty,p_guests,v_price,v_subtotal,v_fee,v_days,v_early,v_late,v_total,DATE_ADD(NOW(),INTERVAL 30 MINUTE));
 SET v_id=LAST_INSERT_ID();
 INSERT INTO payments (booking_id,payment_code,amount) VALUES(v_id,CONCAT('PAY-',REPLACE(UUID(),'-','')),v_total);
 COMMIT;
 SELECT v_id AS booking_id,v_code AS booking_code,v_total AS total_amount;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_request_cancellation` (IN `p_booking` BIGINT UNSIGNED, IN `p_user` BIGINT UNSIGNED, IN `p_reason` TEXT)   BEGIN
 DECLARE v_owner BIGINT UNSIGNED; DECLARE v_status VARCHAR(30); DECLARE v_in DATE;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT user_id,status,check_in INTO v_owner,v_status,v_in FROM bookings WHERE id=p_booking FOR UPDATE;
 IF v_owner IS NULL OR v_owner<>p_user OR v_status<>'confirmed' OR NOW()>=TIMESTAMP(v_in,'14:00:00') OR COALESCE(TRIM(p_reason),'')='' OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_user AND is_active=1) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Pengajuan pembatalan tidak valid'; END IF;
 INSERT INTO cancellation_requests (booking_id,reason) VALUES(p_booking,p_reason);
 COMMIT;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_review_cancellation` (IN `p_request` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED, IN `p_approve` BOOLEAN, IN `p_notes` TEXT)   BEGIN
 DECLARE v_booking,v_branch,v_plan BIGINT UNSIGNED; DECLARE v_bstatus,v_cstatus VARCHAR(30);
 DECLARE v_in DATE; DECLARE v_requested DATETIME; DECLARE v_days INT;
 DECLARE v_early,v_late,v_percent DECIMAL(5,2) DEFAULT 0;
 DECLARE v_paid,v_refund DECIMAL(12,2) DEFAULT 0;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT booking_id INTO v_booking FROM cancellation_requests WHERE id=p_request;
 SELECT b.status,b.check_in,b.insurance_plan_id,b.refund_threshold_days,b.early_refund_percent,b.late_refund_percent,r.branch_id INTO v_bstatus,v_in,v_plan,v_days,v_early,v_late,v_branch FROM bookings b JOIN room_types r ON r.id=b.room_type_id WHERE b.id=v_booking FOR UPDATE;
 SELECT status,requested_at INTO v_cstatus,v_requested FROM cancellation_requests WHERE id=p_request FOR UPDATE;
 IF v_booking IS NULL OR v_cstatus<>'pending' OR v_bstatus<>'confirmed' OR p_approve IS NULL OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND (role='admin' OR (role='staff' AND branch_id=v_branch))) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Pengajuan tidak dapat diproses'; END IF;
 IF p_approve THEN
 SELECT COALESCE(MAX(amount),0) INTO v_paid FROM payments WHERE booking_id=v_booking AND status='paid';
 IF v_plan IS NOT NULL THEN SET v_percent=IF(v_requested<DATE_SUB(TIMESTAMP(v_in,'14:00:00'),INTERVAL v_days DAY),v_early,v_late); END IF;
 SET v_refund=ROUND(v_paid*v_percent/100,2);
 UPDATE cancellation_requests SET status='approved',reviewed_by=p_actor,reviewed_at=NOW(),staff_notes=p_notes,refund_percentage=v_percent,refund_amount=v_refund,refund_status=IF(v_refund>0,'pending','not_applicable') WHERE id=p_request;
 UPDATE bookings SET status='cancelled' WHERE id=v_booking;
 ELSE
 UPDATE cancellation_requests SET status='rejected',reviewed_by=p_actor,reviewed_at=NOW(),staff_notes=p_notes WHERE id=p_request;
 END IF;
 INSERT INTO activity_logs(user_id,action,entity,entity_id,description) VALUES(p_actor,IF(p_approve,'approve','reject'),'cancellation_requests',p_request,p_notes);
 COMMIT;
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Struktur dari tabel `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `action` varchar(50) NOT NULL,
  `entity` varchar(50) NOT NULL,
  `entity_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `entity`, `entity_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 2, 'approve', 'cancellation_requests', 1, 'Pembatalan disetujui - Refund 100% dengan asuransi', NULL, '2026-11-27 05:23:20'),
(2, 2, 'approve', 'cancellation_requests', 2, 'Pembatalan disetujui - Refund 50%', NULL, '2026-11-27 05:26:34'),
(3, 2, 'complete_dummy_refund', 'cancellation_requests', 1, 'Refund 100% sebesar Rp1350000 berhasil dicatat', NULL, '2026-11-27 05:28:06'),
(4, 2, 'complete_dummy_refund', 'cancellation_requests', 2, 'Refund 50% sebesar Rp675000 berhasil dicatat', NULL, '2026-11-27 05:28:06'),
(5, 2, 'check_in', 'bookings', 3, NULL, NULL, '2026-11-27 05:31:45'),
(6, 2, 'check_out', 'bookings', 3, 'Simulasi check-out UAS berhasil', NULL, '2026-11-28 05:00:00'),
(7, 2, 'reject', 'cancellation_requests', 3, 'Pengajuan pembatalan ditolak untuk simulasi UAS', NULL, '2026-11-27 05:35:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `articles`
--

CREATE TABLE `articles` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `author_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(200) NOT NULL,
  `slug` varchar(220) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `published_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `articles`
--

INSERT INTO `articles` (`id`, `author_id`, `title`, `slug`, `excerpt`, `content`, `cover_image`, `status`, `published_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'Tips Memilih Glamping untuk Pemula', 'tips-memilih-glamping', 'Pilih penginapan sesuai kebutuhan.', 'Periksa kapasitas, fasilitas, cuaca, akses lokasi, dan aturan reservasi sebelum memilih glamping.', NULL, 'published', '2026-11-27 09:23:05', '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(2, 1, 'Checklist Perlengkapan Menginap', 'checklist-perlengkapan', 'Persiapan sederhana sebelum berangkat.', 'Siapkan pakaian sesuai cuaca, perlengkapan pribadi, obat pribadi, dan bukti reservasi.', NULL, 'published', '2026-11-27 09:23:05', '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(3, 1, 'Glamping Minimalis di Jawa Tengah', 'glamping-minimalis', 'Nikmati alam dengan nyaman.', 'Pilih destinasi yang sesuai, bawa barang seperlunya, dan jaga kebersihan lingkungan selama menginap.', NULL, 'published', '2026-11-27 09:23:05', '2026-11-27 02:23:05', '2026-11-27 02:23:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `bookings`
--

CREATE TABLE `bookings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_code` varchar(40) NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `room_type_id` bigint(20) UNSIGNED NOT NULL,
  `insurance_plan_id` bigint(20) UNSIGNED DEFAULT NULL,
  `contact_name` varchar(100) NOT NULL,
  `contact_email` varchar(150) NOT NULL,
  `contact_phone` varchar(20) NOT NULL,
  `check_in` date NOT NULL,
  `check_out` date NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `guest_count` int(10) UNSIGNED NOT NULL,
  `price_per_night` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `insurance_fee` decimal(12,2) NOT NULL DEFAULT 0.00,
  `refund_threshold_days` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `early_refund_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `late_refund_percent` decimal(5,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) NOT NULL,
  `status` enum('pending_payment','confirmed','checked_in','completed','cancelled','expired') NOT NULL DEFAULT 'pending_payment',
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data untuk tabel `bookings`
--

INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `room_type_id`, `insurance_plan_id`, `contact_name`, `contact_email`, `contact_phone`, `check_in`, `check_out`, `quantity`, `guest_count`, `price_per_night`, `subtotal`, `insurance_fee`, `refund_threshold_days`, `early_refund_percent`, `late_refund_percent`, `total_amount`, `status`, `expires_at`, `created_at`, `updated_at`) VALUES
(1, 'GLP-bb4e6decea2111f1846948684a0d13a7', 3, 1, 1, 'User Demo', 'user@demo.test', '081234567890', '2026-12-07', '2026-12-09', 1, 2, 650000.00, 1300000.00, 50000.00, 3, 100.00, 50.00, 1350000.00, 'cancelled', '2026-11-27 12:46:42', '2026-11-27 05:16:42', '2026-11-27 05:23:20'),
(2, 'GLP-ea1becf4ea2211f1846948684a0d13a7', 3, 1, 1, 'Test Refund 50%', 'user@demo.test', '081234567890', '2026-11-29', '2026-12-01', 1, 2, 650000.00, 1300000.00, 50000.00, 3, 100.00, 50.00, 1350000.00, 'cancelled', '2026-11-27 12:55:10', '2026-11-27 05:25:10', '2026-11-27 05:26:34'),
(3, 'GLP-a52d6a35ea2311f1846948684a0d13a7', 3, 1, NULL, 'Test Check In Out', 'user@demo.test', '081234567890', '2026-11-27', '2026-11-28', 1, 2, 650000.00, 650000.00, 0.00, 0, 0.00, 0.00, 650000.00, 'completed', '2026-11-27 13:00:24', '2026-11-27 05:30:24', '2026-11-28 05:00:00'),
(4, 'GLP-603af7e3ea2411f1846948684a0d13a7', 3, 1, NULL, 'Test Rejected Cancellation', 'user@demo.test', '081234567890', '2026-12-02', '2026-12-03', 1, 2, 650000.00, 650000.00, 0.00, 0, 0.00, 0.00, 650000.00, 'confirmed', '2026-11-27 13:05:37', '2026-11-27 05:35:37', '2026-11-27 05:35:46'),
(5, 'GLP-9c977d5eea2411f1846948684a0d13a7', 3, 3, NULL, 'Test Staff Access', 'user@demo.test', '081234567890', '2026-12-04', '2026-12-05', 1, 2, 450000.00, 450000.00, 0.00, 0, 0.00, 0.00, 450000.00, 'confirmed', '2026-11-27 13:07:19', '2026-11-27 05:37:19', '2026-11-27 05:37:32');

-- --------------------------------------------------------

--
-- Struktur dari tabel `branches`
--

CREATE TABLE `branches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `location` varchar(150) NOT NULL,
  `address` text DEFAULT NULL,
  `description` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `branches`
--

INSERT INTO `branches` (`id`, `branch_code`, `name`, `slug`, `location`, `address`, `description`, `phone`, `cover_image`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'GLP-01', 'GLAMPURA HIGHLAND', 'glampura-highland', 'Dieng, Jawa Tengah', NULL, 'Retret dataran tinggi dengan suasana sejuk.', NULL, NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(2, 'GLP-02', 'GLAMPURA FOREST', 'glampura-forest', 'Tawangmangu, Karanganyar', NULL, 'Penginapan bernuansa hutan pinus.', NULL, NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(3, 'GLP-03', 'GLAMPURA VALLEY', 'glampura-valley', 'Bandungan, Kabupaten Semarang', NULL, 'Penginapan dengan panorama lembah.', NULL, NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(4, 'GLP-04', 'GLAMPURA MOUNTAIN', 'glampura-mountain', 'Selo, Boyolali', NULL, 'Retret dengan panorama pegunungan.', NULL, NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(5, 'GLP-05', 'GLAMPURA NATURE', 'glampura-nature', 'Baturraden, Banyumas', NULL, 'Pengalaman menginap dekat alam.', NULL, NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(6, 'GLP-06', 'GLAMPURA COASTAL', 'glampura-coastal', 'Karimunjawa, Jepara', NULL, 'Penginapan bernuansa pesisir.', NULL, NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `cancellation_requests`
--

CREATE TABLE `cancellation_requests` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `reason` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `staff_notes` text DEFAULT NULL,
  `refund_percentage` decimal(5,2) NOT NULL DEFAULT 0.00,
  `refund_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `refund_status` enum('not_applicable','pending','completed') NOT NULL DEFAULT 'not_applicable',
  `refund_notes` text DEFAULT NULL,
  `refunded_at` datetime DEFAULT NULL,
  `requested_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ;

--
-- Dumping data untuk tabel `cancellation_requests`
--

INSERT INTO `cancellation_requests` (`id`, `booking_id`, `reason`, `status`, `reviewed_by`, `staff_notes`, `refund_percentage`, `refund_amount`, `refund_status`, `refund_notes`, `refunded_at`, `requested_at`, `reviewed_at`) VALUES
(1, 1, 'Perubahan jadwal liburan - Pengujian refund 100%', 'approved', 2, 'Pembatalan disetujui - Refund 100% dengan asuransi', 100.00, 1350000.00, 'completed', 'Refund 100% sebesar Rp1350000 berhasil dicatat', '2026-11-27 12:28:06', '2026-11-27 12:21:51', '2026-11-27 12:23:20'),
(2, 2, 'Perubahan jadwal - Pengujian refund 50%', 'approved', 2, 'Pembatalan disetujui - Refund 50%', 50.00, 675000.00, 'completed', 'Refund 50% sebesar Rp675000 berhasil dicatat', '2026-11-27 12:28:06', '2026-11-27 12:26:19', '2026-11-27 12:26:34'),
(3, 4, 'Pengujian penolakan pembatalan', 'rejected', 2, 'Pengajuan pembatalan ditolak untuk simulasi UAS', 0.00, 0.00, 'not_applicable', NULL, NULL, '2026-11-27 12:35:46', '2026-11-27 12:35:58'),
(4, 5, 'Pengujian hak akses staff multicabang', 'pending', NULL, NULL, 0.00, 0.00, 'not_applicable', NULL, NULL, '2026-11-27 12:37:32', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `insurance_plans`
--

CREATE TABLE `insurance_plans` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `premium` decimal(12,2) NOT NULL,
  `full_refund_days` int(10) UNSIGNED NOT NULL DEFAULT 3,
  `early_refund_percent` decimal(5,2) NOT NULL DEFAULT 100.00,
  `late_refund_percent` decimal(5,2) NOT NULL DEFAULT 50.00,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ;

--
-- Dumping data untuk tabel `insurance_plans`
--

INSERT INTO `insurance_plans` (`id`, `name`, `premium`, `full_refund_days`, `early_refund_percent`, `late_refund_percent`, `is_active`) VALUES
(1, 'Glampura Stay Protection', 50000.00, 3, 100.00, 50.00, 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `payment_code` varchar(40) NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` enum('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `payment_code`, `payment_method`, `amount`, `status`, `paid_at`, `created_at`, `updated_at`) VALUES
(1, 1, 'PAY-bb4f4b6dea2111f1846948684a0d13a7', 'dummy_transfer', 1350000.00, 'paid', '2026-11-27 12:17:37', '2026-11-27 05:16:42', '2026-11-27 05:17:37'),
(2, 2, 'PAY-ea1eba4aea2211f1846948684a0d13a7', 'dummy_transfer', 1350000.00, 'paid', '2026-11-27 12:26:02', '2026-11-27 05:25:10', '2026-11-27 05:26:02'),
(3, 3, 'PAY-a52d7865ea2311f1846948684a0d13a7', 'dummy_transfer', 650000.00, 'paid', '2026-11-27 12:31:12', '2026-11-27 05:30:24', '2026-11-27 05:31:12'),
(4, 4, 'PAY-603b0a22ea2411f1846948684a0d13a7', 'dummy_transfer', 650000.00, 'paid', '2026-11-27 12:35:46', '2026-11-27 05:35:37', '2026-11-27 05:35:46'),
(5, 5, 'PAY-9c9787b9ea2411f1846948684a0d13a7', 'dummy_transfer', 450000.00, 'paid', '2026-11-27 12:37:32', '2026-11-27 05:37:19', '2026-11-27 05:37:32');

-- --------------------------------------------------------

--
-- Struktur dari tabel `room_categories`
--

CREATE TABLE `room_categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `room_categories`
--

INSERT INTO `room_categories` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'Safari Tent', 'Tenda premium', '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(2, 'Dome Glamping', 'Unit berbentuk kubah', '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(3, 'Luxury Cabin', 'Kabin bernuansa alam', '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(4, 'Family Lodge', 'Unit keluarga', '2026-11-27 02:23:05', '2026-11-27 02:23:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `room_types`
--

CREATE TABLE `room_types` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `capacity` int(10) UNSIGNED NOT NULL,
  `total_stock` int(10) UNSIGNED NOT NULL,
  `price_per_night` decimal(12,2) NOT NULL,
  `facilities` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data untuk tabel `room_types`
--

INSERT INTO `room_types` (`id`, `branch_id`, `category_id`, `name`, `description`, `capacity`, `total_stock`, `price_per_night`, `facilities`, `cover_image`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 2, 'Highland Dome', NULL, 2, 8, 650000.00, 'Wi-Fi, kamar mandi, pemanas air', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(2, 1, 3, 'Highland Cabin', NULL, 4, 5, 950000.00, 'Wi-Fi, teras, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(3, 2, 1, 'Forest Safari', NULL, 2, 10, 450000.00, 'Teras, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(4, 2, 3, 'Forest Cabin', NULL, 4, 6, 850000.00, 'Wi-Fi, teras, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(5, 3, 2, 'Valley Dome', NULL, 2, 7, 600000.00, 'Wi-Fi, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(6, 3, 4, 'Valley Family Lodge', NULL, 6, 4, 1200000.00, 'Wi-Fi, ruang keluarga, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(7, 4, 1, 'Mountain Safari', NULL, 2, 8, 500000.00, 'Teras, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(8, 4, 3, 'Mountain Cabin', NULL, 4, 5, 900000.00, 'Wi-Fi, teras, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(9, 5, 2, 'Nature Dome', NULL, 2, 8, 550000.00, 'Wi-Fi, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(10, 5, 4, 'Nature Family Lodge', NULL, 6, 4, 1100000.00, 'Wi-Fi, ruang keluarga, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(11, 6, 1, 'Coastal Safari', NULL, 2, 6, 750000.00, 'Teras, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(12, 6, 3, 'Coastal Cabin', NULL, 4, 4, 1250000.00, 'Wi-Fi, teras, kamar mandi', NULL, 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stays`
--

CREATE TABLE `stays` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `booking_id` bigint(20) UNSIGNED NOT NULL,
  `checked_in_by` bigint(20) UNSIGNED NOT NULL,
  `checked_out_by` bigint(20) UNSIGNED DEFAULT NULL,
  `checked_in_at` datetime NOT NULL DEFAULT current_timestamp(),
  `checked_out_at` datetime DEFAULT NULL,
  `notes` text DEFAULT NULL
) ;

--
-- Dumping data untuk tabel `stays`
--

INSERT INTO `stays` (`id`, `booking_id`, `checked_in_by`, `checked_out_by`, `checked_in_at`, `checked_out_at`, `notes`) VALUES
(1, 3, 2, 2, '2026-11-27 12:31:45', '2026-11-28 12:00:00', 'Simulasi check-out UAS berhasil');

-- --------------------------------------------------------

--
-- Struktur dari tabel `stay_checklists`
--

CREATE TABLE `stay_checklists` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `stay_id` bigint(20) UNSIGNED NOT NULL,
  `stage` enum('check_in','check_out') NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `is_checked` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `checked_by` bigint(20) UNSIGNED DEFAULT NULL,
  `checked_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `stay_checklists`
--

INSERT INTO `stay_checklists` (`id`, `stay_id`, `stage`, `item_name`, `is_checked`, `notes`, `checked_by`, `checked_at`) VALUES
(1, 1, 'check_in', 'Kebersihan kamar', 1, 'Lolos pemeriksaan simulasi', 2, '2026-11-27 12:33:41'),
(2, 1, 'check_in', 'Kondisi fasilitas', 1, 'Lolos pemeriksaan simulasi', 2, '2026-11-27 12:33:41'),
(3, 1, 'check_in', 'Penyerahan kunci', 1, 'Lolos pemeriksaan simulasi', 2, '2026-11-27 12:33:41'),
(4, 1, 'check_out', 'Pengembalian kunci', 1, 'Lolos pemeriksaan simulasi', 2, '2026-11-28 12:00:00'),
(5, 1, 'check_out', 'Pemeriksaan kamar', 1, 'Lolos pemeriksaan simulasi', 2, '2026-11-28 12:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `branch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `role` enum('admin','staff','user') NOT NULL DEFAULT 'user',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `branch_id`, `name`, `email`, `password`, `phone`, `address`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, NULL, 'Admin Demo', 'admin@demo.test', '$2y$12$AXHc05795bf9.maP7HLKTu/8YzVCrvadL5X5BBnSMdLVfuYhWwt8C', NULL, NULL, 'admin', 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(2, 1, 'Staff Demo Highland', 'staff@demo.test', '$2y$12$uKQiaGFVLG.dHa5g9R4BoeTBQj7YRi7i/ko2ML/KgP8HFYEXLXw9G', NULL, NULL, 'staff', 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05'),
(3, NULL, 'User Demo', 'user@demo.test', '$2y$12$LP5Q0BU0U4SOcROaOcI5rewmyx.4bUjH.To4iWncK5CdgVrNuVMUa', NULL, NULL, 'user', 1, '2026-11-27 02:23:05', '2026-11-27 02:23:05');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_activity` (`user_id`,`created_at`);

--
-- Indeks untuk tabel `articles`
--
ALTER TABLE `articles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`),
  ADD KEY `author_id` (`author_id`);

--
-- Indeks untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_code` (`booking_code`),
  ADD KEY `insurance_plan_id` (`insurance_plan_id`),
  ADD KEY `idx_stock` (`room_type_id`,`status`,`check_in`,`check_out`),
  ADD KEY `idx_user_date` (`user_id`,`created_at`);

--
-- Indeks untuk tabel `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_code` (`branch_code`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indeks untuk tabel `cancellation_requests`
--
ALTER TABLE `cancellation_requests`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `reviewed_by` (`reviewed_by`);

--
-- Indeks untuk tabel `insurance_plans`
--
ALTER TABLE `insurance_plans`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD UNIQUE KEY `payment_code` (`payment_code`);

--
-- Indeks untuk tabel `room_categories`
--
ALTER TABLE `room_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indeks untuk tabel `room_types`
--
ALTER TABLE `room_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `branch_id` (`branch_id`,`name`),
  ADD KEY `category_id` (`category_id`);

--
-- Indeks untuk tabel `stays`
--
ALTER TABLE `stays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `booking_id` (`booking_id`),
  ADD KEY `checked_in_by` (`checked_in_by`),
  ADD KEY `checked_out_by` (`checked_out_by`);

--
-- Indeks untuk tabel `stay_checklists`
--
ALTER TABLE `stay_checklists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stay_id` (`stay_id`,`stage`,`item_name`),
  ADD KEY `checked_by` (`checked_by`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `branch_id` (`branch_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `articles`
--
ALTER TABLE `articles`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `branches`
--
ALTER TABLE `branches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `cancellation_requests`
--
ALTER TABLE `cancellation_requests`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `insurance_plans`
--
ALTER TABLE `insurance_plans`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `room_categories`
--
ALTER TABLE `room_categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `room_types`
--
ALTER TABLE `room_types`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stays`
--
ALTER TABLE `stays`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `stay_checklists`
--
ALTER TABLE `stay_checklists`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `articles`
--
ALTER TABLE `articles`
  ADD CONSTRAINT `articles_ibfk_1` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`insurance_plan_id`) REFERENCES `insurance_plans` (`id`);

--
-- Ketidakleluasaan untuk tabel `cancellation_requests`
--
ALTER TABLE `cancellation_requests`
  ADD CONSTRAINT `cancellation_requests_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `cancellation_requests_ibfk_2` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`);

--
-- Ketidakleluasaan untuk tabel `room_types`
--
ALTER TABLE `room_types`
  ADD CONSTRAINT `room_types_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `room_types_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `room_categories` (`id`);

--
-- Ketidakleluasaan untuk tabel `stays`
--
ALTER TABLE `stays`
  ADD CONSTRAINT `stays_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`),
  ADD CONSTRAINT `stays_ibfk_2` FOREIGN KEY (`checked_in_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `stays_ibfk_3` FOREIGN KEY (`checked_out_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `stay_checklists`
--
ALTER TABLE `stay_checklists`
  ADD CONSTRAINT `stay_checklists_ibfk_1` FOREIGN KEY (`stay_id`) REFERENCES `stays` (`id`),
  ADD CONSTRAINT `stay_checklists_ibfk_2` FOREIGN KEY (`checked_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
