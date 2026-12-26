-- =====================================================================
-- LOVEENA CRM : DATABASE SETUP  (safe to run again - never deletes data)
-- Tables: users (admins), leads (website enquiries), lead_notes,
--         lead_followups
-- =====================================================================

-- Admins who sign in at /admin.
CREATE TABLE IF NOT EXISTS users (
    id int unsigned NOT NULL AUTO_INCREMENT,
    name varchar(100) NOT NULL,
    email varchar(190) NOT NULL,
    phone varchar(20) NULL,
    alternate_phone varchar(20) NULL,
    address text,
    aadhar_number varchar(20) NULL,
    pan_number varchar(20) NULL,
    designation varchar(100) NULL,
    date_of_joining date NULL,
    date_of_birth date NULL,
    emergency_contact_name varchar(100) NULL,
    emergency_contact_phone varchar(20) NULL,
    profile_photo varchar(255) NULL,
    aadhar_front varchar(255) NULL,
    aadhar_back varchar(255) NULL,
    pan_card_image varchar(255) NULL,
    password_hash varchar(255) NOT NULL,
    role varchar(20) NOT NULL DEFAULT 'admin',
    created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enquiries sent from the website contact form (Enquiry Management).
CREATE TABLE IF NOT EXISTS leads (
    id int unsigned NOT NULL AUTO_INCREMENT,
    name varchar(120) NOT NULL,
    email varchar(190) NOT NULL,
    phone varchar(20) NULL,
    subject varchar(200) NULL,
    message text NOT NULL,
    status enum('new','contacted','quoted','won','lost','spam','learner','lead','not_interested') NOT NULL DEFAULT 'new',
    is_important tinyint(1) NOT NULL DEFAULT '0',
    is_client tinyint(1) NOT NULL DEFAULT '0',
    client_requested_at datetime NULL,
    client_requested_by varchar(150) NULL,
    is_read tinyint(1) NOT NULL DEFAULT '0',
    notes text,
    created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_leads_status (status),
    KEY idx_leads_important (is_important),
    KEY idx_leads_client (is_client),
    KEY idx_leads_read (is_read),
    KEY idx_leads_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Upgrade for databases created before the 'not_interested' status existed.
ALTER TABLE leads MODIFY status
    enum('new','contacted','quoted','won','lost','spam','learner','lead','not_interested') NOT NULL DEFAULT 'new';

-- Notes written on an enquiry by an admin.
CREATE TABLE IF NOT EXISTS lead_notes (
    id int unsigned NOT NULL AUTO_INCREMENT,
    lead_id int unsigned NOT NULL,
    user_id int unsigned NULL,
    note text NOT NULL,
    created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_lead_notes_lead (lead_id),
    KEY fk_lead_notes_user (user_id),
    CONSTRAINT fk_lead_notes_lead FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE CASCADE,
    CONSTRAINT fk_lead_notes_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Follow-ups on an enquiry: a call-back scheduled (default 2 days out), then
-- completed with an outcome note. Overdue = pending and due_date in the past.
CREATE TABLE IF NOT EXISTS lead_followups (
    id int unsigned NOT NULL AUTO_INCREMENT,
    lead_id int unsigned NOT NULL,
    due_date date NOT NULL,
    remark varchar(500) NULL,
    status enum('pending','done') NOT NULL DEFAULT 'pending',
    outcome text NULL,
    created_by varchar(150) NULL,
    completed_by varchar(150) NULL,
    completed_at datetime NULL,
    created_at timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_followups_lead (lead_id),
    KEY idx_followups_status_due (status, due_date),
    CONSTRAINT fk_followups_lead FOREIGN KEY (lead_id) REFERENCES leads (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
