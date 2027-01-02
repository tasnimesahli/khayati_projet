-- ================================================================
-- KHAYATI DATABASE SCHEMA
-- Moroccan Tailoring Management Platform
-- Simplified relational database structure for student PFE presentation
-- All comments and database values in English
-- ================================================================

CREATE DATABASE IF NOT EXISTS khayati_db
DEFAULT CHARACTER SET utf8
COLLATE utf8_unicode_ci;

USE khayati_db;

-- ----------------------------------------------------------------
-- TABLE: tailors (Couturiers)
-- Stores tailor accounts, passwords, and public profile data
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tailors (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    city VARCHAR(100) NOT NULL,
    specialty VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    phone VARCHAR(30) NOT NULL,
    shop VARCHAR(255) NOT NULL,
    description TEXT,
    avatar VARCHAR(255) DEFAULT 'front_end/images/tailor_avatar.jpg',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ----------------------------------------------------------------
-- TABLE: clients (Customers)
-- Each tailor manages their own clients with specific measurements
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS clients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tailor_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    email VARCHAR(100),
    address VARCHAR(255),
    gender ENUM('F', 'M') DEFAULT 'F',
    -- Moroccan traditional clothing measurements
    shoulders VARCHAR(50), -- Shoulder width
    chest VARCHAR(50),     -- Chest size
    waist VARCHAR(50),     -- Waist size
    hips VARCHAR(50),      -- Hips size
    sleeves VARCHAR(50),   -- Sleeve length
    neck VARCHAR(50),      -- Neck circumference
    total_length VARCHAR(50), -- Total garment length
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tailor_id) REFERENCES tailors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ----------------------------------------------------------------
-- TABLE: commandes (Sewing Orders)
-- Tracking orders linked to a tailor and a client
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tailor_id INT NOT NULL,
    client_id INT NOT NULL,
    order_code VARCHAR(50) NOT NULL UNIQUE,      -- KHY-XXXX
    tracking_code VARCHAR(50) NOT NULL UNIQUE,   -- TRK-XXXX
    clothing_type VARCHAR(100) NOT NULL,        -- Caftan, Takchita, Djellaba...
    description TEXT,
    measurements TEXT,                           -- Client measurements snapshot at order time
    status ENUM('Pending', 'In Progress', 'Completed', 'Delivered') DEFAULT 'Pending',
    comment TEXT,
    price DECIMAL(10,2) DEFAULT 0.00,
    advance_payment DECIMAL(10,2) DEFAULT 0.00,
    delivery_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tailor_id) REFERENCES tailors(id) ON DELETE CASCADE,
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ----------------------------------------------------------------
-- TABLE: portfolio_images (Creations Gallery)
-- Public portfolio creations uploaded by tailors
-- ----------------------------------------------------------------
CREATE TABLE IF NOT EXISTS portfolio_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tailor_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    caption VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tailor_id) REFERENCES tailors(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- ================================================================
-- INSERT EXAMPLE DATA (sanitized placeholders)
-- All names, emails, phone numbers and addresses below are fictional
-- placeholders (example.com / 06 00 00 00 0x). Password values are
-- clearly invalid placeholders, not real hashes: set a real bcrypt
-- hash before using any of these accounts.
-- ================================================================

-- Tailors
INSERT INTO tailors (id, username, password, fullname, city, specialty, email, phone, shop, description, avatar)
VALUES
(1, 'tailor_one', 'INVALID_PLACEHOLDER_NOT_A_REAL_HASH', 'Tailor One', 'Fez', 'Caftan & Takchita Haute Couture', 'tailor.one@example.com', '06 00 00 00 01', 'Atelier Example One', 'Professional tailor specializing in traditional Fez Caftans and wedding Takchitas, hand-embroidered with gold thread.', 'back_end/uploads/avatars/placeholder.jpg'),
(2, 'tailor_two', 'INVALID_PLACEHOLDER_NOT_A_REAL_HASH', 'Tailor Two', 'Marrakech', 'Djellaba & Jabador Traditionnel', 'tailor.two@example.com', '06 00 00 00 02', 'Atelier Example Two', 'Master artisan creating modern and traditional Djellabas and Jabadors in the Marrakech Medina.', 'back_end/uploads/avatars/placeholder.jpg');

-- Clients
INSERT INTO clients (id, tailor_id, name, phone, email, address, gender, shoulders, chest, waist, hips, sleeves, neck, total_length)
VALUES
(1, 1, 'Client One', '06 00 00 00 03', 'client.one@example.com', 'Example Street, Fez', 'F', '40cm', '92cm', '76cm', '100cm', '60cm', '36cm', '145cm'),
(2, 1, 'Client Two', '06 00 00 00 04', 'client.two@example.com', 'Example Avenue, Fez', 'F', '38cm', '88cm', '72cm', '96cm', '58cm', '35cm', '140cm'),
(3, 2, 'Client Three', '06 00 00 00 05', 'client.three@example.com', 'Example District, Marrakech', 'M', '45cm', '105cm', '95cm', '110cm', '62cm', '42cm', '150cm');

-- Commandes
INSERT INTO commandes (id, tailor_id, client_id, order_code, tracking_code, clothing_type, description, measurements, status, comment, price, advance_payment, delivery_date)
VALUES
(1, 1, 1, 'KHY-1001', 'TRK-1001', 'Caftan Moderne', 'Modern green velvet caftan with golden sfifa and handmade embroidery.', 'Shoulders: 40cm, Chest: 92cm, Waist: 76cm, Hips: 100cm, Sleeves: 60cm, Neck: 36cm, Length: 145cm', 'In Progress', 'Embroidery work is in progress. Sfifa delivery is pending.', 4500.00, 1500.00, '2026-06-15'),
(2, 1, 2, 'KHY-1002', 'TRK-1002', 'Takchita', 'Bridal white two-piece takchita made with silk and lace.', 'Shoulders: 38cm, Chest: 88cm, Waist: 72cm, Hips: 96cm, Sleeves: 58cm, Neck: 35cm, Length: 140cm', 'Pending', 'Fabric received and measurements verified. Cutting scheduled next week.', 8000.00, 3000.00, '2026-07-20'),
(3, 2, 3, 'KHY-1003', 'TRK-1003', 'Djellaba', 'Blue royal Djellaba finished with modern Randa.', 'Shoulders: 45cm, Chest: 105cm, Waist: 95cm, Hips: 110cm, Sleeves: 62cm, Neck: 42cm, Length: 150cm', 'Completed', 'Djellaba is completed, ironed, and ready for pickup.', 1800.00, 800.00, '2026-05-30');

-- Portfolio Images
INSERT INTO portfolio_images (id, tailor_id, image_path, caption)
VALUES
(1, 1, 'back_end/uploads/portfolio/placeholder_caftan.jpg', 'Modern green caftan with luxury embroidery.'),
(2, 1, 'back_end/uploads/portfolio/placeholder_takchita.jpg', 'White wedding takchita design.'),
(3, 2, 'back_end/uploads/portfolio/placeholder_djellaba.jpg', 'Traditional handmade Moroccan djellaba.');
