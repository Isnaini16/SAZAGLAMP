-- database/migrasi-staff-semua-cabang.sql
-- Fungsi : mengizinkan role STAFF memproses check-in, check-out, pembatalan, dan refund di SEMUA cabang.
-- Cara   : phpMyAdmin > pilih database db_sazaglamp > tab SQL > tempel seluruh isi file ini > Kirim/Go.
-- Aman diulang (DROP PROCEDURE IF EXISTS). Tidak mengubah data/tabel.

DELIMITER $$

DROP PROCEDURE IF EXISTS `sp_check_in`$$
CREATE PROCEDURE `sp_check_in` (IN `p_booking` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED)   BEGIN
 DECLARE v_branch BIGINT UNSIGNED; DECLARE v_status VARCHAR(30); DECLARE v_in DATE; DECLARE v_stay BIGINT UNSIGNED;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT b.status,b.check_in,r.branch_id INTO v_status,v_in,v_branch FROM bookings b JOIN room_types r ON r.id=b.room_type_id WHERE b.id=p_booking FOR UPDATE;
 IF v_status IS NULL OR v_status<>'confirmed' OR v_in<>CURDATE() OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND role IN ('admin','staff')) OR EXISTS(SELECT 1 FROM cancellation_requests WHERE booking_id=p_booking AND status='pending') THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Check-in tidak dapat diproses'; END IF;
 INSERT INTO stays(booking_id,checked_in_by) VALUES(p_booking,p_actor);
 SET v_stay=LAST_INSERT_ID();
 INSERT INTO stay_checklists(stay_id,stage,item_name) VALUES
 (v_stay,'check_in','Kebersihan kamar'),(v_stay,'check_in','Kondisi fasilitas'),(v_stay,'check_in','Penyerahan kunci'),(v_stay,'check_out','Pengembalian kunci'),(v_stay,'check_out','Pemeriksaan kamar');
 UPDATE bookings SET status='checked_in' WHERE id=p_booking;
 INSERT INTO activity_logs(user_id,action,entity,entity_id) VALUES(p_actor,'check_in','bookings',p_booking);
 COMMIT;
END$$

DROP PROCEDURE IF EXISTS `sp_check_out`$$
CREATE PROCEDURE `sp_check_out` (IN `p_booking` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED, IN `p_notes` TEXT)   BEGIN
 DECLARE v_branch BIGINT UNSIGNED; DECLARE v_status VARCHAR(30); DECLARE v_out DATE;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT b.status,b.check_out,r.branch_id INTO v_status,v_out,v_branch FROM bookings b JOIN room_types r ON r.id=b.room_type_id WHERE b.id=p_booking FOR UPDATE;
 IF v_status IS NULL OR v_status<>'checked_in' OR v_out<>CURDATE() OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND role IN ('admin','staff')) OR EXISTS(SELECT 1 FROM stay_checklists sc JOIN stays s ON s.id=sc.stay_id WHERE s.booking_id=p_booking AND sc.is_checked=0) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Check-out tidak dapat diproses'; END IF;
 UPDATE stays SET checked_out_by=p_actor,checked_out_at=NOW(),notes=p_notes WHERE booking_id=p_booking AND checked_out_at IS NULL;
 IF ROW_COUNT()<>1 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Catatan menginap tidak valid'; END IF;
 UPDATE bookings SET status='completed' WHERE id=p_booking;
 INSERT INTO activity_logs(user_id,action,entity,entity_id,description) VALUES(p_actor,'check_out','bookings',p_booking,p_notes);
 COMMIT;
END$$

DROP PROCEDURE IF EXISTS `sp_review_cancellation`$$
CREATE PROCEDURE `sp_review_cancellation` (IN `p_request` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED, IN `p_approve` BOOLEAN, IN `p_notes` TEXT)   BEGIN
 DECLARE v_booking,v_branch,v_plan BIGINT UNSIGNED; DECLARE v_bstatus,v_cstatus VARCHAR(30);
 DECLARE v_in DATE; DECLARE v_requested DATETIME; DECLARE v_days INT;
 DECLARE v_early,v_late,v_percent DECIMAL(5,2) DEFAULT 0;
 DECLARE v_paid,v_refund DECIMAL(12,2) DEFAULT 0;
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT booking_id INTO v_booking FROM cancellation_requests WHERE id=p_request;
 SELECT b.status,b.check_in,b.insurance_plan_id,b.refund_threshold_days,b.early_refund_percent,b.late_refund_percent,r.branch_id INTO v_bstatus,v_in,v_plan,v_days,v_early,v_late,v_branch FROM bookings b JOIN room_types r ON r.id=b.room_type_id WHERE b.id=v_booking FOR UPDATE;
 SELECT status,requested_at INTO v_cstatus,v_requested FROM cancellation_requests WHERE id=p_request FOR UPDATE;
 IF v_booking IS NULL OR v_cstatus<>'pending' OR v_bstatus<>'confirmed' OR p_approve IS NULL OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND role IN ('admin','staff')) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Pengajuan tidak dapat diproses'; END IF;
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

DROP PROCEDURE IF EXISTS `sp_complete_dummy_refund`$$
CREATE PROCEDURE `sp_complete_dummy_refund` (IN `p_request` BIGINT UNSIGNED, IN `p_actor` BIGINT UNSIGNED, IN `p_notes` TEXT)   BEGIN
 DECLARE v_branch BIGINT UNSIGNED; DECLARE v_status,v_refund VARCHAR(30);
 DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;
 START TRANSACTION;
 SELECT r.branch_id,c.status,c.refund_status INTO v_branch,v_status,v_refund FROM cancellation_requests c JOIN bookings b ON b.id=c.booking_id JOIN room_types r ON r.id=b.room_type_id WHERE c.id=p_request FOR UPDATE;
 IF v_status IS NULL OR v_status<>'approved' OR v_refund<>'pending' OR NOT EXISTS(SELECT 1 FROM users WHERE id=p_actor AND is_active=1 AND role IN ('admin','staff')) THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Refund tidak dapat diproses'; END IF;
 UPDATE cancellation_requests SET refund_status='completed',refund_notes=p_notes,refunded_at=NOW() WHERE id=p_request;
 INSERT INTO activity_logs(user_id,action,entity,entity_id,description) VALUES(p_actor,'complete_dummy_refund','cancellation_requests',p_request,p_notes);
 COMMIT;
END$$

DELIMITER ;
