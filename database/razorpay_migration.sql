-- Kia Website Database Migration for Razorpay
-- Run this if you already have the orders table and want to add Razorpay support

USE kia_website;

-- Add Razorpay columns if they don't exist
ALTER TABLE orders
    MODIFY COLUMN payment_method ENUM('cod','card','upi','netbanking','razorpay') NOT NULL DEFAULT 'cod' AFTER shipping_pincode;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS payment_status ENUM('pending','paid','failed') NOT NULL DEFAULT 'pending' AFTER discount_amount;

ALTER TABLE orders
    ADD COLUMN IF NOT EXISTS razorpay_payment_id VARCHAR(255) DEFAULT NULL AFTER payment_status;
