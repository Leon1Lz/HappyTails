-- FEATURE 1: Add phone_number column to bookings table
ALTER TABLE bookings ADD COLUMN phone_number VARCHAR(20) AFTER customer_name;

-- FEATURE 2: No-Show status already supported (just use in app)

-- FEATURE 3: Pet Profile System - Create pets table
CREATE TABLE IF NOT EXISTS pets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    customer_id INT NOT NULL,
    pet_name VARCHAR(100) NOT NULL,
    pet_type VARCHAR(50) NOT NULL,
    breed VARCHAR(100),
    color VARCHAR(100),
    age INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Create index for faster queries
CREATE INDEX idx_pets_customer ON pets(customer_id);
