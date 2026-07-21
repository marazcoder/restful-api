CREATE DATABASE IF NOT EXISTS `restful_api` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE `restful_api`;

CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `category` VARCHAR(100) DEFAULT NULL,
    `stock` INT DEFAULT 0,
    `status` ENUM('active','inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `api_keys` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `api_key` VARCHAR(64) NOT NULL UNIQUE,
    `name` VARCHAR(100) NOT NULL,
    `rate_limit` INT DEFAULT 100,
    `status` ENUM('active','inactive') DEFAULT 'active',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `products` (`name`, `description`, `price`, `category`, `stock`) VALUES
('Laptop Pro', '16GB RAM, 512GB SSD', 15000.00, 'Elektronik', 25),
('iPhone 15', '128GB Siyah', 42000.00, 'Elektronik', 50),
('Samsung TV', '55 İnç 4K', 28000.00, 'Elektronik', 15),
('Kulaklık', 'Kablosuz Bluetooth', 500.00, 'Aksesuar', 200),
('Klavye', 'Mekanik RGB', 800.00, 'Aksesuar', 150);

INSERT INTO `api_keys` (`api_key`, `name`, `rate_limit`) VALUES
('demo-api-key-12345', 'Demo Key', 100);
