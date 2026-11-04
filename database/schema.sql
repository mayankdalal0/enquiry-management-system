
-- =========================================
-- 1. CREATE DATABASE
-- =========================================

CREATE DATABASE IF NOT EXISTS enquiry_management
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE enquiry_management;


-- =========================================
-- 2. ENQUIRIES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS enquiries (

    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    name VARCHAR(100) NOT NULL,

    email VARCHAR(150) NOT NULL,

    phone VARCHAR(20) NOT NULL,

    subject VARCHAR(200) DEFAULT NULL,

    message TEXT NOT NULL,

    status VARCHAR(30) NOT NULL DEFAULT 'New',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_enquiries_status (status),

    INDEX idx_enquiries_created_at (created_at)

) ENGINE=InnoDB;


-- =========================================
-- 3. ENQUIRY ACTIVITIES TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS enquiry_activities (

    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    enquiry_id INT UNSIGNED NOT NULL,

    activity_type VARCHAR(50) NOT NULL,

    old_status VARCHAR(30) DEFAULT NULL,

    new_status VARCHAR(30) DEFAULT NULL,

    remarks TEXT DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_activity_enquiry

        FOREIGN KEY (enquiry_id)

        REFERENCES enquiries(id)

        ON DELETE CASCADE,

    INDEX idx_activity_enquiry_id (enquiry_id)

) ENGINE=InnoDB;


-- =========================================
-- 4. ENQUIRY FOLLOW-UPS TABLE
-- =========================================

CREATE TABLE IF NOT EXISTS enquiry_followups (

    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    enquiry_id INT UNSIGNED NOT NULL,

    followup_date DATETIME NOT NULL,

    outcome VARCHAR(100) DEFAULT NULL,

    notes TEXT DEFAULT NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_followup_enquiry

        FOREIGN KEY (enquiry_id)

        REFERENCES enquiries(id)

        ON DELETE CASCADE,

    INDEX idx_followup_enquiry_id (enquiry_id),

    INDEX idx_followup_date (followup_date)

) ENGINE=InnoDB;
