-- One-time upgrade for databases created with the earlier verification schema.
-- This preserves legacy columns and data while adding the fields expected by
-- the current retailer submission and verifier review pages.

ALTER TABLE manufacturer_codes
    MODIFY product_name VARCHAR(200) NULL,
    MODIFY source_reference VARCHAR(255) NULL,
    ADD COLUMN claimed_product_id BIGINT UNSIGNED NULL AFTER source_reference,
    ADD CONSTRAINT fk_manufacturer_codes_claimed_product
        FOREIGN KEY (claimed_product_id) REFERENCES products(id) ON DELETE SET NULL;

ALTER TABLE product_submissions
    ADD COLUMN barcode VARCHAR(50) NOT NULL DEFAULT '' AFTER serial_code,
    ADD COLUMN retailer_response TEXT NULL AFTER review_notes,
    ADD COLUMN updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP;

ALTER TABLE product_submissions
    CHANGE COLUMN review_notes reviewer_notes TEXT NULL;

ALTER TABLE product_submissions
    MODIFY status ENUM('pending', 'requested_info', 'approved', 'rejected', 'needs_info')
        NOT NULL DEFAULT 'pending';
