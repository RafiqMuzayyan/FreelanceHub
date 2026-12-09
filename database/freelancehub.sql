-- =============================================================
-- FreelanceHub - Full Database Schema
-- Stack   : PHP Native + MySQLi + MySQL/MariaDB
-- Tables : 16
-- Charset : utf8mb4
--
-- IMPORTANT:
-- 1. This script creates the database if it does not exist.
-- 2. It does NOT DROP databases or tables. It is intended for
--    a fresh/empty FreelanceHub database.
-- 3. If a table already exists, MySQL will report an error.
-- 4. Business rules such as payment deadlines, role checks,
--    refund calculations and status transitions must also be
--    validated in the PHP application.
-- =============================================================

CREATE DATABASE IF NOT EXISTS freelancehub
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE freelancehub;

SET NAMES utf8mb4;

-- =============================================================
-- 1. USERS
-- Stores regular users and administrator accounts.
-- A regular user is a Client by default. A Freelancer is a user
-- who also has a row in freelancer_profiles.
-- =============================================================
CREATE TABLE users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(25) DEFAULT NULL,
    avatar_path VARCHAR(255) DEFAULT NULL,
    account_type ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    status ENUM('active', 'suspended') NOT NULL DEFAULT 'active',
    last_activity_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_account_status (account_type, status),
    KEY idx_users_last_activity (last_activity_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 2. FREELANCER PROFILES
-- One-to-one extension of users. The existence of this profile
-- gives a regular user access to Freelancer features.
-- Bank details are sensitive and must not be exposed in pages.
-- =============================================================
CREATE TABLE freelancer_profiles (
    user_id BIGINT UNSIGNED NOT NULL,
    headline VARCHAR(150) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    location VARCHAR(150) DEFAULT NULL,
    experience_years TINYINT UNSIGNED NOT NULL DEFAULT 0,
    bank_name VARCHAR(100) DEFAULT NULL,
    bank_account_holder VARCHAR(100) DEFAULT NULL,
    bank_account_number VARCHAR(50) DEFAULT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    CONSTRAINT fk_freelancer_profiles_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_freelancer_profiles_location (location),
    KEY idx_freelancer_profiles_available (is_available)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 3. CATEGORIES
-- Categories maintained by Admin and used by marketplace services.
-- =============================================================
CREATE TABLE categories (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL,
    description TEXT DEFAULT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 4. SERVICES
-- Services offered by a Freelancer. Orders keep a title snapshot,
-- so historical orders remain readable if a service is removed.
-- =============================================================
CREATE TABLE services (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    freelancer_id BIGINT UNSIGNED NOT NULL,
    category_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL,
    description TEXT NOT NULL,
    starting_price DECIMAL(15,2) NOT NULL,
    estimated_days SMALLINT UNSIGNED NOT NULL,
    cover_image_path VARCHAR(255) DEFAULT NULL,
    status ENUM('active', 'inactive', 'removed') NOT NULL DEFAULT 'active',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_services_slug (slug),
    CONSTRAINT fk_services_freelancer
        FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_services_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_services_freelancer (freelancer_id),
    KEY idx_services_category_status (category_id, status),
    KEY idx_services_price (starting_price),
    KEY idx_services_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 5. PORTFOLIOS
-- Portfolio items owned by a Freelancer.
-- =============================================================
CREATE TABLE portfolios (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    freelancer_id BIGINT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    image_path VARCHAR(255) NOT NULL,
    project_url VARCHAR(255) DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_portfolios_freelancer
        FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_portfolios_freelancer_created (freelancer_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 6. ORDERS
-- Main order record joining Client, Freelancer and Service.
-- Agreement/payment/work/revision/dispute details are recorded in
-- their own related tables. Cancellation request data is kept here
-- to avoid an extra table for the agreed project scope.
-- =============================================================
CREATE TABLE orders (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_code VARCHAR(30) NOT NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    freelancer_id BIGINT UNSIGNED NOT NULL,
    service_id BIGINT UNSIGNED DEFAULT NULL,
    service_title VARCHAR(150) NOT NULL,
    requirements TEXT NOT NULL,
    status ENUM(
        'negotiation',
        'waiting_agreement',
        'awaiting_dp_payment',
        'dp_verification',
        'in_progress',
        'preview_submitted',
        'awaiting_final_payment',
        'final_verification',
        'awaiting_client_approval',
        'revision_requested',
        'disputed',
        'overdue',
        'cancellation_review',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'negotiation',
    work_started_at DATETIME DEFAULT NULL,
    work_deadline_at DATETIME DEFAULT NULL,
    client_approval_due_at DATETIME DEFAULT NULL,
    completed_at DATETIME DEFAULT NULL,
    cancelled_at DATETIME DEFAULT NULL,
    cancellation_type ENUM('client_request', 'freelancer_request', 'missed_deadline') DEFAULT NULL,
    cancellation_requested_by BIGINT UNSIGNED DEFAULT NULL,
    cancellation_reason TEXT DEFAULT NULL,
    cancellation_status ENUM('none', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'none',
    cancellation_decided_by BIGINT UNSIGNED DEFAULT NULL,
    cancellation_decision_note TEXT DEFAULT NULL,
    cancellation_requested_at DATETIME DEFAULT NULL,
    cancellation_decided_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_order_code (order_code),
    -- Composite unique key supports a review FK that verifies the
    -- reviewer and reviewed Freelancer belong to this exact order.
    UNIQUE KEY uq_orders_parties (id, client_id, freelancer_id),
    CONSTRAINT fk_orders_client
        FOREIGN KEY (client_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_freelancer
        FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_orders_service
        FOREIGN KEY (service_id) REFERENCES services (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_orders_cancellation_requester
        FOREIGN KEY (cancellation_requested_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_orders_cancellation_admin
        FOREIGN KEY (cancellation_decided_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_orders_client_status (client_id, status),
    KEY idx_orders_freelancer_status (freelancer_id, status),
    KEY idx_orders_service (service_id),
    KEY idx_orders_work_deadline (status, work_deadline_at),
    KEY idx_orders_approval_deadline (status, client_approval_due_at),
    KEY idx_orders_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 7. AGREEMENTS
-- Stores each Agreement Form version. Each revision/resend creates
-- a new version. The approved version must be locked by PHP logic.
-- =============================================================
CREATE TABLE agreements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    version_no SMALLINT UNSIGNED NOT NULL,
    scope_description TEXT NOT NULL,
    deliverables_description TEXT NOT NULL,
    terms TEXT DEFAULT NULL,
    total_amount DECIMAL(15,2) NOT NULL,
    dp_amount DECIMAL(15,2) NOT NULL,
    remaining_amount DECIMAL(15,2) NOT NULL,
    estimated_duration_days SMALLINT UNSIGNED NOT NULL,
    status ENUM('draft', 'sent', 'change_requested', 'approved', 'superseded', 'expired') NOT NULL DEFAULT 'draft',
    client_response_note TEXT DEFAULT NULL,
    sent_at DATETIME DEFAULT NULL,
    expires_at DATETIME DEFAULT NULL,
    responded_at DATETIME DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_agreements_order_version (order_id, version_no),
    CONSTRAINT fk_agreements_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_agreements_order_status (order_id, status),
    KEY idx_agreements_expiry (status, expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 8. DISPUTES
-- One dispute record per order in the current project scope.
-- Responses from both parties are stored in messages.dispute_id.
-- =============================================================
CREATE TABLE disputes (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    opened_by BIGINT UNSIGNED NOT NULL,
    reason VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    status ENUM('open', 'under_review', 'resolved', 'closed') NOT NULL DEFAULT 'open',
    decision ENUM('client_wins', 'freelancer_wins') DEFAULT NULL,
    resolution_note TEXT DEFAULT NULL,
    resolved_by BIGINT UNSIGNED DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_disputes_order (order_id),
    UNIQUE KEY uq_disputes_id_order (id, order_id),
    CONSTRAINT fk_disputes_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_disputes_opener
        FOREIGN KEY (opened_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_disputes_resolver
        FOREIGN KEY (resolved_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_disputes_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 9. MESSAGES
-- Text-only order chat. dispute_id is populated for a response
-- that belongs to a dispute. No attachment/read-receipt fields.
-- =============================================================
CREATE TABLE messages (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    dispute_id BIGINT UNSIGNED DEFAULT NULL,
    message_type ENUM('chat', 'dispute_response') NOT NULL DEFAULT 'chat',
    message_text TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_messages_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_messages_sender
        FOREIGN KEY (sender_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_messages_dispute_order
        FOREIGN KEY (dispute_id, order_id) REFERENCES disputes (id, order_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_messages_order_created (order_id, created_at),
    KEY idx_messages_dispute_created (dispute_id, created_at),
    KEY idx_messages_sender (sender_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 10. ORDER UPDATES
-- Combines progress updates and work file deliveries:
-- progress, preview, final and revision_delivery.
-- Files should be stored under private storage, not public assets.
-- =============================================================
CREATE TABLE order_updates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    uploaded_by BIGINT UNSIGNED NOT NULL,
    update_type ENUM('progress', 'preview', 'final', 'revision_delivery') NOT NULL,
    message TEXT DEFAULT NULL,
    file_path VARCHAR(255) DEFAULT NULL,
    original_file_name VARCHAR(255) DEFAULT NULL,
    mime_type VARCHAR(100) DEFAULT NULL,
    file_size BIGINT UNSIGNED DEFAULT NULL,
    version_no SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_order_updates_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_order_updates_user
        FOREIGN KEY (uploaded_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_order_updates_order_created (order_id, created_at),
    KEY idx_order_updates_type (order_id, update_type, version_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 11. REVISION REQUESTS
-- Unique (order_id, request_number) plus request_number values 1-2
-- support the maximum of two revisions per order. PHP must also
-- validate scope and current order state before accepting a request.
-- =============================================================
CREATE TABLE revision_requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    deliverable_id BIGINT UNSIGNED NOT NULL,
    response_update_id BIGINT UNSIGNED DEFAULT NULL,
    request_number TINYINT UNSIGNED NOT NULL,
    description TEXT NOT NULL,
    status ENUM('requested', 'completed', 'rejected') NOT NULL DEFAULT 'requested',
    requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_revision_order_number (order_id, request_number),
    CONSTRAINT fk_revision_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_revision_deliverable
        FOREIGN KEY (deliverable_id) REFERENCES order_updates (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_revision_response_update
        FOREIGN KEY (response_update_id) REFERENCES order_updates (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_revision_order_status (order_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 12. PAYMENTS
-- One DP and one final-payment record per order.
-- Refund information is stored with the original payment record.
-- No platform commission formula is assumed in this schema.
-- =============================================================
CREATE TABLE payments (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    agreement_id BIGINT UNSIGNED NOT NULL,
    payment_type ENUM('dp', 'final') NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('awaiting_payment', 'pending_verification', 'verified', 'expired', 'cancelled') NOT NULL DEFAULT 'awaiting_payment',
    due_at DATETIME DEFAULT NULL,
    verified_by BIGINT UNSIGNED DEFAULT NULL,
    verified_at DATETIME DEFAULT NULL,
    refund_amount DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    refund_status ENUM('none', 'pending', 'processed') NOT NULL DEFAULT 'none',
    refund_reason TEXT DEFAULT NULL,
    refund_processed_by BIGINT UNSIGNED DEFAULT NULL,
    refund_processed_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_payments_order_type (order_id, payment_type),
    CONSTRAINT fk_payments_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_payments_agreement
        FOREIGN KEY (agreement_id) REFERENCES agreements (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_payments_verifier
        FOREIGN KEY (verified_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_payments_refund_admin
        FOREIGN KEY (refund_processed_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_payments_status_due (status, due_at),
    KEY idx_payments_refund_status (refund_status),
    KEY idx_payments_agreement (agreement_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 13. PAYMENT PROOFS
-- Each re-upload creates a new row; rejected evidence is preserved.
-- Admin has up to 24 hours for verification. After rejection,
-- the re-upload deadline is stored in resubmit_due_at.
-- =============================================================
CREATE TABLE payment_proofs (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    payment_id BIGINT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_file_name VARCHAR(255) DEFAULT NULL,
    mime_type VARCHAR(100) DEFAULT NULL,
    file_size BIGINT UNSIGNED DEFAULT NULL,
    status ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT DEFAULT NULL,
    reviewed_by BIGINT UNSIGNED DEFAULT NULL,
    submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    verification_due_at DATETIME DEFAULT NULL,
    reviewed_at DATETIME DEFAULT NULL,
    resubmit_due_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_payment_proofs_payment
        FOREIGN KEY (payment_id) REFERENCES payments (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_payment_proofs_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_payment_proofs_payment_submitted (payment_id, submitted_at),
    KEY idx_payment_proofs_status_deadline (status, verification_due_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 14. WITHDRAWALS
-- One payout record per completed order. batch_code allows Admin
-- to process several payout records together without another table.
-- Bank details are snapshots, so later profile changes do not alter
-- the destination recorded for an earlier payout.
-- =============================================================
CREATE TABLE withdrawals (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    freelancer_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(15,2) NOT NULL,
    status ENUM('pending', 'processing', 'paid', 'failed') NOT NULL DEFAULT 'pending',
    batch_code VARCHAR(50) DEFAULT NULL,
    bank_name VARCHAR(100) NOT NULL,
    bank_account_holder VARCHAR(100) NOT NULL,
    bank_account_number VARCHAR(50) NOT NULL,
    transfer_reference VARCHAR(100) DEFAULT NULL,
    processed_by BIGINT UNSIGNED DEFAULT NULL,
    failure_reason TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    processed_at DATETIME DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_withdrawals_order (order_id),
    CONSTRAINT fk_withdrawals_order
        FOREIGN KEY (order_id) REFERENCES orders (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_withdrawals_freelancer
        FOREIGN KEY (freelancer_id) REFERENCES freelancer_profiles (user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_withdrawals_admin
        FOREIGN KEY (processed_by) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE SET NULL,
    KEY idx_withdrawals_freelancer_status (freelancer_id, status),
    KEY idx_withdrawals_batch (batch_code),
    KEY idx_withdrawals_status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 15. REVIEWS
-- One review per order. The composite FK ensures the client and
-- freelancer IDs match the parties recorded on that order.
-- Only Client-to-Freelancer rating is supported.
-- =============================================================
CREATE TABLE reviews (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id BIGINT UNSIGNED NOT NULL,
    client_id BIGINT UNSIGNED NOT NULL,
    freelancer_id BIGINT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_order (order_id),
    CONSTRAINT fk_reviews_order_parties
        FOREIGN KEY (order_id, client_id, freelancer_id)
        REFERENCES orders (id, client_id, freelancer_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_reviews_freelancer_rating (freelancer_id, rating),
    KEY idx_reviews_client (client_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- 16. NOTIFICATIONS
-- Notifications for Client, Freelancer and Admin users.
-- =============================================================
CREATE TABLE notifications (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id BIGINT UNSIGNED NOT NULL,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(150) NOT NULL,
    body TEXT NOT NULL,
    action_url VARCHAR(255) DEFAULT NULL,
    read_at DATETIME DEFAULT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_notifications_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    KEY idx_notifications_user_read (user_id, read_at),
    KEY idx_notifications_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- END OF SCHEMA
-- Expected tables: 16
-- =============================================================
