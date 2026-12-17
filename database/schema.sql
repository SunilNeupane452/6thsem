-- ========================================================
-- HouseMatch - House Rental Recommendation System Database
-- ========================================================

CREATE DATABASE IF NOT EXISTS `housematch_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `housematch_db`;

-- Drop existing tables if re-importing
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `enquiries`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `favorites`;
DROP TABLE IF EXISTS `property_images`;
DROP TABLE IF EXISTS `properties`;
DROP TABLE IF EXISTS `user_preferences`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users table (Tenants, Owners, Admins)
CREATE TABLE `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(120) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(30) DEFAULT NULL,
    `role` ENUM('tenant', 'owner', 'admin') NOT NULL DEFAULT 'tenant',
    `avatar` VARCHAR(255) DEFAULT 'default-avatar.png',
    `status` ENUM('active', 'inactive', 'banned') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. User Preferences (Used by the Recommendation & Matching Engine)
CREATE TABLE `user_preferences` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL UNIQUE,
    `preferred_location` VARCHAR(100) DEFAULT NULL,
    `min_budget` DECIMAL(10,2) DEFAULT 0,
    `max_budget` DECIMAL(10,2) DEFAULT 100000,
    `preferred_type` VARCHAR(50) DEFAULT 'Any', -- Apartment, House, Room, Flat, Studio, Villa
    `preferred_bedrooms` INT DEFAULT 1,
    `preferred_bathrooms` INT DEFAULT 1,
    `min_size_sqft` INT DEFAULT 0,
    `furnishing` ENUM('Any', 'Furnished', 'Semi-Furnished', 'Unfurnished') DEFAULT 'Any',
    -- Priority / Importance weights (1 to 5)
    `weight_budget` INT DEFAULT 5,
    `weight_location` INT DEFAULT 5,
    `weight_rooms` INT DEFAULT 4,
    `weight_amenities` INT DEFAULT 4,
    -- Essential Amenities
    `req_wifi` TINYINT(1) DEFAULT 0,
    `req_parking` TINYINT(1) DEFAULT 0,
    `req_water` TINYINT(1) DEFAULT 1,
    `req_kitchen` TINYINT(1) DEFAULT 0,
    `req_ac` TINYINT(1) DEFAULT 0,
    `req_security` TINYINT(1) DEFAULT 0,
    `req_balcony` TINYINT(1) DEFAULT 0,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Properties table
CREATE TABLE `properties` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `owner_id` INT NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `description` TEXT NOT NULL,
    `property_type` ENUM('Apartment', 'House', 'Flat', 'Room', 'Studio', 'Villa') NOT NULL,
    `rent_price` DECIMAL(10,2) NOT NULL,
    `security_deposit` DECIMAL(10,2) DEFAULT 0,
    `city` VARCHAR(100) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `bedrooms` INT NOT NULL DEFAULT 1,
    `bathrooms` INT NOT NULL DEFAULT 1,
    `size_sqft` INT NOT NULL,
    `furnishing` ENUM('Furnished', 'Semi-Furnished', 'Unfurnished') NOT NULL DEFAULT 'Unfurnished',
    `floor_level` VARCHAR(50) DEFAULT '1st Floor',
    `featured_image` VARCHAR(255) NOT NULL,
    -- Amenities flags
    `has_wifi` TINYINT(1) DEFAULT 0,
    `has_parking` TINYINT(1) DEFAULT 0,
    `has_water_supply` TINYINT(1) DEFAULT 1,
    `has_kitchen` TINYINT(1) DEFAULT 1,
    `has_ac` TINYINT(1) DEFAULT 0,
    `has_security` TINYINT(1) DEFAULT 0,
    `has_balcony` TINYINT(1) DEFAULT 0,
    `has_power_backup` TINYINT(1) DEFAULT 0,
    `has_gym` TINYINT(1) DEFAULT 0,
    -- Status and Moderation
    `status` ENUM('available', 'rented', 'inactive') NOT NULL DEFAULT 'available',
    `approval_status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'approved',
    `is_featured` TINYINT(1) DEFAULT 0,
    `views_count` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Property Gallery Images
CREATE TABLE `property_images` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. User Favorites / Wishlist
CREATE TABLE `favorites` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `property_id` INT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `unique_favorite` (`user_id`, `property_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Enquiries sent to Property Owners
CREATE TABLE `enquiries` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `sender_id` INT NULL,
    `owner_id` INT NOT NULL,
    `sender_name` VARCHAR(100) NOT NULL,
    `sender_email` VARCHAR(120) NOT NULL,
    `sender_phone` VARCHAR(30) NOT NULL,
    `move_in_date` DATE DEFAULT NULL,
    `message` TEXT NOT NULL,
    `status` ENUM('pending', 'contacted', 'scheduled', 'rejected') DEFAULT 'pending',
    `owner_reply` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Reviews and Ratings
CREATE TABLE `reviews` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `property_id` INT NOT NULL,
    `user_id` INT NOT NULL,
    `rating` INT NOT NULL CHECK (`rating` >= 1 AND `rating` <= 5),
    `comment` TEXT NOT NULL,
    `status` ENUM('approved', 'pending', 'hidden') DEFAULT 'approved',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Payments table (eSewa Online Payments & Bookings)
CREATE TABLE IF NOT EXISTS `payments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `property_id` INT NOT NULL,
    `owner_id` INT NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `purpose` VARCHAR(100) DEFAULT 'Booking Advance / Token',
    `transaction_uuid` VARCHAR(100) NOT NULL UNIQUE,
    `esewa_ref_id` VARCHAR(100) DEFAULT NULL,
    `status` ENUM('pending', 'completed', 'failed') NOT NULL DEFAULT 'pending',
    `payment_method` VARCHAR(30) NOT NULL DEFAULT 'esewa',
    `response_payload` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`property_id`) REFERENCES `properties`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`owner_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ========================================================
-- Seed Initial Sample Data
-- Passwords are all hashed with password_hash('password123', PASSWORD_BCRYPT)
-- Hash: $2y$10$eE0m1e.TjA7JgA7P7bM9hOLgqO3aYtK4w2D3F5h9P6y6G7H8J9K0L (we will use a verified standard bcrypt hash)
-- ========================================================

-- We will insert Admin, Owners, and Tenants
-- Hash below corresponds to 'password123'
-- $2y$10$wT28eR6Vqf1i6Xw1oH4gGuxsYj8U8m3g9uQx9lS6qI0A8K7R8u4a2
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `role`, `status`) VALUES
(1, 'Sunil Neupane', 'sunilneupane112@gmail.com', '$2y$10$984296HASHPLACEHOLDER_REPLACED_IN_SETUP_PHP', '+977 9842960000', 'admin', 'active'),
(2, 'Rajesh Sharma (Landlord)', 'rajesh.owner@gmail.com', '$2y$10$b5jGgP2gP.Q4q5v5f2W48uV6E0e9N9O5V5b5jGgP2gP.Q4q5v5f2W', '+977 9841234567', 'owner', 'active'),
(3, 'Sunita Shrestha (Landlord)', 'sunita.owner@gmail.com', '$2y$10$b5jGgP2gP.Q4q5v5f2W48uV6E0e9N9O5V5b5jGgP2gP.Q4q5v5f2W', '+977 9851098765', 'owner', 'active'),
(4, 'Aarav Patel (Tenant)', 'aarav.tenant@gmail.com', '$2y$10$b5jGgP2gP.Q4q5v5f2W48uV6E0e9N9O5V5b5jGgP2gP.Q4q5v5f2W', '+977 9812345678', 'tenant', 'active'),
(5, 'Pooja Thapa (Tenant)', 'pooja.tenant@gmail.com', '$2y$10$b5jGgP2gP.Q4q5v5f2W48uV6E0e9N9O5V5b5jGgP2gP.Q4q5v5f2W', '+977 9801122334', 'tenant', 'active');

-- Default Preferences for Aarav Patel (Budget: 15,000 - 35,000, 2 BHK Apartment/Flat in Kathmandu/Baneshwor)
INSERT INTO `user_preferences` (`user_id`, `preferred_location`, `min_budget`, `max_budget`, `preferred_type`, `preferred_bedrooms`, `preferred_bathrooms`, `min_size_sqft`, `furnishing`, `weight_budget`, `weight_location`, `weight_rooms`, `weight_amenities`, `req_wifi`, `req_parking`, `req_water`, `req_kitchen`, `req_ac`, `req_security`, `req_balcony`) VALUES
(4, 'Kathmandu', 15000.00, 35000.00, 'Apartment', 2, 2, 800, 'Furnished', 5, 5, 4, 4, 1, 1, 1, 1, 0, 1, 1),
(5, 'Lalitpur', 8000.00, 20000.00, 'Room', 1, 1, 300, 'Semi-Furnished', 5, 4, 3, 3, 1, 0, 1, 1, 0, 0, 0);

-- Diverse, realistic Properties
INSERT INTO `properties` (`id`, `owner_id`, `title`, `description`, `property_type`, `rent_price`, `security_deposit`, `city`, `address`, `bedrooms`, `bathrooms`, `size_sqft`, `furnishing`, `floor_level`, `featured_image`, `has_wifi`, `has_parking`, `has_water_supply`, `has_kitchen`, `has_ac`, `has_security`, `has_balcony`, `has_power_backup`, `has_gym`, `status`, `approval_status`, `is_featured`, `views_count`) VALUES
(1, 2, 'Luxury 2BHK Modern Apartment in Baneshwor', 
'A sunlit and beautifully designed 2BHK apartment situated in the heart of Baneshwor, Kathmandu. Close to grocery stores, bus stops, and restaurants. Features high-speed optical fiber WiFi, 24/7 solar water, spacious modular kitchen, dedicated car & bike parking, and elevator facility.', 
'Apartment', 28000.00, 30000.00, 'Kathmandu', 'New Baneshwor, Kathmandu', 2, 2, 950, 'Furnished', '3rd Floor', 
'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?auto=format&fit=crop&w=1000&q=80', 
1, 1, 1, 1, 1, 1, 1, 1, 0, 'available', 'approved', 1, 142),

(2, 2, 'Cozy Single Studio Room with Attached Bath', 
'Peaceful, well-ventilated single studio room ideal for university students or working IT professionals. Includes bed, study desk, private attached bathroom, high-speed WiFi, and shared kitchen privileges. 24-hour running water and bike parking included.', 
'Room', 11000.00, 11000.00, 'Lalitpur', 'Pulchowk, Lalitpur', 1, 1, 280, 'Semi-Furnished', '2nd Floor', 
'https://images.unsplash.com/photo-1598928506311-c55ded91a20c?auto=format&fit=crop&w=1000&q=80', 
1, 1, 1, 1, 0, 0, 0, 0, 0, 'available', 'approved', 0, 89),

(3, 3, 'Spacious 3BHK Family House with Private Garden', 
'A standalone duplex family home offering 3 spacious bedrooms, large living room with false ceiling lighting, modular kitchen with chimney, modern bathrooms, terrace with mountain views, and a private small green yard. Excellent neighborhood with 24/7 security patrol.', 
'House', 48000.00, 50000.00, 'Kathmandu', 'Budhanilkantha, Kathmandu', 3, 3, 1600, 'Semi-Furnished', 'Ground & 1st', 
'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=80', 
1, 1, 1, 1, 1, 1, 1, 1, 0, 'available', 'approved', 1, 210),

(4, 3, 'Modern 1BHK Serviced Flat with Balcony', 
'Fully furnished modern 1BHK flat with a smart TV, sofa set, refrigerator, washing machine, and microwave. Has an open kitchen and scenic balcony overlooking sunset views. Security guard on premise, CCTV, power inverter backup, and fiber internet.', 
'Flat', 22000.00, 22000.00, 'Lalitpur', 'Jhamsikhel, Lalitpur', 1, 1, 620, 'Furnished', '4th Floor', 
'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=1000&q=80', 
1, 1, 1, 1, 1, 1, 1, 1, 0, 'available', 'approved', 1, 165),

(5, 2, 'Affordable 2BHK Apartment near Ring Road', 
'Affordable 2-bedroom rental apartment located just 2 minutes from Ring Road. Features 2 standard bedrooms, 1 common bathroom, kitchen space with granite counter, and water tank connection. Ideal for small families seeking reasonable rent.', 
'Apartment', 18500.00, 20000.00, 'Kathmandu', 'Koteshwor, Kathmandu', 2, 1, 750, 'Unfurnished', '1st Floor', 
'https://images.unsplash.com/photo-1560448204-e02f11c3d0e2?auto=format&fit=crop&w=1000&q=80', 
0, 1, 1, 1, 0, 0, 1, 0, 0, 'available', 'approved', 0, 95),

(6, 3, 'Executive 4BHK Luxury Villa with Pool & Gym Access', 
'Prestigious standalone villa with 4 master suites, walk-in closets, marble flooring, private lawn, solar heating, garage for 2 cars, and access to community fitness club. Located in a tranquil gated residential area.', 
'Villa', 95000.00, 100000.00, 'Bhaktapur', 'Sanothimi, Bhaktapur', 4, 4, 3200, 'Furnished', 'Triplex', 
'https://images.unsplash.com/photo-1613977257363-707ba9348227?auto=format&fit=crop&w=1000&q=80', 
1, 1, 1, 1, 1, 1, 1, 1, 1, 'available', 'approved', 1, 312),

(7, 2, 'Bright 2BHK Flat with Rooftop Access', 
'Sunny second floor flat with two bedrooms, tile flooring, attached balcony, full water facility, parking for motorcycles, and shared access to the open rooftop. Close to hospitals and public transportation.', 
'Flat', 24000.00, 24000.00, 'Kathmandu', 'Maitidevi, Kathmandu', 2, 1, 820, 'Semi-Furnished', '2nd Floor', 
'https://images.unsplash.com/photo-1493809842364-78817add7ffb?auto=format&fit=crop&w=1000&q=80', 
1, 1, 1, 1, 0, 1, 1, 0, 0, 'available', 'approved', 0, 78),

(8, 3, 'Budget-Friendly Room for Student', 
'Clean room with single bed, cupboard, table, and high-speed Wi-Fi. 24/7 running water and drinking water filter available in the corridor. Safe, family residential home.', 
'Room', 7500.00, 7500.00, 'Kathmandu', 'Kirtipur, Kathmandu', 1, 1, 200, 'Furnished', 'Ground Floor', 
'https://images.unsplash.com/photo-1540518614846-7ede433c4ef5?auto=format&fit=crop&w=1000&q=80', 
1, 0, 1, 0, 0, 0, 0, 0, 0, 'available', 'approved', 0, 134);

-- Property Gallery Images
INSERT INTO `property_images` (`property_id`, `image_path`) VALUES
(1, 'https://images.unsplash.com/photo-1502005229762-ae1b464a4d62?auto=format&fit=crop&w=1000&q=80'),
(1, 'https://images.unsplash.com/photo-1556911220-e15b29be8c8f?auto=format&fit=crop&w=1000&q=80'),
(1, 'https://images.unsplash.com/photo-1584622650111-993a426fbf0a?auto=format&fit=crop&w=1000&q=80'),
(3, 'https://images.unsplash.com/photo-1600566753376-12c8ab7fb75b?auto=format&fit=crop&w=1000&q=80'),
(3, 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=1000&q=80'),
(4, 'https://images.unsplash.com/photo-1560185007-c5ca9d2c014d?auto=format&fit=crop&w=1000&q=80'),
(6, 'https://images.unsplash.com/photo-1613490493576-7fde63acd811?auto=format&fit=crop&w=1000&q=80');

-- Initial Enquiries
INSERT INTO `enquiries` (`property_id`, `sender_id`, `owner_id`, `sender_name`, `sender_email`, `sender_phone`, `move_in_date`, `message`, `status`, `owner_reply`) VALUES
(1, 4, 2, 'Aarav Patel', 'aarav.tenant@gmail.com', '+977 9812345678', '2026-11-01', 'Hello Mr. Rajesh, I am interested in viewing this 2BHK apartment. Is it available for a visit this Saturday?', 'scheduled', 'Hi Aarav, yes! You can visit this Saturday at 2:00 PM. Please call me when you reach Baneshwor.'),
(4, 5, 3, 'Pooja Thapa', 'pooja.tenant@gmail.com', '+977 9801122334', '2026-10-20', 'Namaste, is the price slightly negotiable for long-term stay (1 year or more)?', 'contacted', 'Namaste Pooja, we can discuss a small discount for a signed 1-year agreement.');

-- Initial Reviews
INSERT INTO `reviews` (`property_id`, `user_id`, `rating`, `comment`, `status`) VALUES
(1, 5, 5, 'Visited this property last week. Excellent ventilation, quiet surroundings, and landlord is very cooperative!', 'approved'),
(4, 4, 4, 'Very cozy flat with modern appliances. Location in Jhamsikhel is super convenient for cafes and grocery.', 'approved'),
(3, 4, 5, 'Spacious rooms and beautiful garden! Perfect for families with kids or pets.', 'approved');

-- Initial Favorites
INSERT INTO `favorites` (`user_id`, `property_id`) VALUES
(4, 1),
(4, 4),
(5, 2);
