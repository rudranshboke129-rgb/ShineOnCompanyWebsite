-- =========================================================
-- ShineOn Company Website Database
-- MySQL 8.0+ / MariaDB 10.6+ (JSON support required)
-- =========================================================
CREATE DATABASE IF NOT EXISTS shineon_company
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE shineon_company;

SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS saved_addresses;
DROP TABLE IF EXISTS wishlist;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS support_tickets;
DROP TABLE IF EXISTS contact_messages;
DROP TABLE IF EXISTS dealer_inquiries;
DROP TABLE IF EXISTS distributor_inquiries;
DROP TABLE IF EXISTS newsletter;
DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS testimonials;
DROP TABLE IF EXISTS blogs;
DROP TABLE IF EXISTS gallery;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS settings;
DROP TABLE IF EXISTS admins;

CREATE TABLE categories (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(160) NOT NULL UNIQUE,
  name VARCHAR(180) NOT NULL,
  icon VARCHAR(100) DEFAULT NULL,
  description TEXT DEFAULT NULL,
  image VARCHAR(500) DEFAULT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(180) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  sku VARCHAR(80) DEFAULT NULL UNIQUE,
  short_description TEXT DEFAULT NULL,
  description LONGTEXT DEFAULT NULL,
  price DECIMAL(12,2) DEFAULT NULL,
  image VARCHAR(500) DEFAULT NULL,
  gallery JSON DEFAULT NULL,
  features JSON DEFAULT NULL,
  benefits JSON DEFAULT NULL,
  `usage` JSON DEFAULT NULL,
  sizes JSON DEFAULT NULL,
  specifications JSON DEFAULT NULL,
  ingredients TEXT DEFAULT NULL,
  brochure VARCHAR(500) DEFAULT NULL,
  stock INT NOT NULL DEFAULT 0,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  badge VARCHAR(100) DEFAULT NULL,
  rating DECIMAL(3,2) NOT NULL DEFAULT 0,
  review_count INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON UPDATE CASCADE,
  INDEX idx_products_category (category_id),
  INDEX idx_products_featured (featured),
  FULLTEXT INDEX ft_products_search (name,short_description,description)
) ENGINE=InnoDB;

CREATE TABLE users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  phone VARCHAR(30) DEFAULT NULL,
  password_hash VARCHAR(255) NOT NULL,
  status ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
  email_verified_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE password_resets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE saved_addresses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  label VARCHAR(80) DEFAULT 'Home',
  recipient_name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address_line1 VARCHAR(255) NOT NULL,
  address_line2 VARCHAR(255) DEFAULT NULL,
  city VARCHAR(120) NOT NULL,
  state VARCHAR(120) NOT NULL,
  pincode VARCHAR(12) NOT NULL,
  is_default TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_address_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE wishlist (
  user_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id,product_id),
  CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  session_key VARCHAR(128) DEFAULT NULL,
  coupon_code VARCHAR(60) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_cart_session (session_key)
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED NOT NULL,
  size VARCHAR(80) DEFAULT 'Standard',
  quantity INT NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cart_product_size (cart_id,product_id,size),
  CONSTRAINT fk_cartitem_cart FOREIGN KEY (cart_id) REFERENCES carts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cartitem_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_number VARCHAR(40) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  customer_name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  billing_address TEXT NOT NULL,
  shipping_address TEXT NOT NULL,
  city VARCHAR(120) DEFAULT NULL,
  state VARCHAR(120) DEFAULT NULL,
  pincode VARCHAR(12) DEFAULT NULL,
  gst_number VARCHAR(40) DEFAULT NULL,
  payment_method VARCHAR(40) NOT NULL DEFAULT 'COD',
  payment_status ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  status VARCHAR(60) NOT NULL DEFAULT 'Order Received',
  subtotal DECIMAL(12,2) NOT NULL DEFAULT 0,
  discount DECIMAL(12,2) NOT NULL DEFAULT 0,
  gst DECIMAL(12,2) NOT NULL DEFAULT 0,
  shipping DECIMAL(12,2) NOT NULL DEFAULT 0,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  notes TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_order_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_order_status (status),
  INDEX idx_order_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id BIGINT UNSIGNED NOT NULL,
  product_id BIGINT UNSIGNED DEFAULT NULL,
  product_name VARCHAR(180) NOT NULL,
  sku VARCHAR(80) DEFAULT NULL,
  size VARCHAR(80) DEFAULT NULL,
  price DECIMAL(12,2) NOT NULL,
  quantity INT NOT NULL,
  line_total DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_orderitem_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_orderitem_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE contact_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) DEFAULT NULL,
  phone VARCHAR(30) NOT NULL,
  subject VARCHAR(160) DEFAULT NULL,
  message TEXT NOT NULL,
  status ENUM('new','in_progress','closed') DEFAULT 'new',
  admin_notes TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE dealer_inquiries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  business_name VARCHAR(180) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(190) NOT NULL,
  city VARCHAR(120) NOT NULL,
  business_type VARCHAR(120) DEFAULT NULL,
  monthly_requirement VARCHAR(120) DEFAULT NULL,
  gst_number VARCHAR(40) DEFAULT NULL,
  message TEXT DEFAULT NULL,
  status ENUM('new','reviewing','approved','rejected') DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE distributor_inquiries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  company_name VARCHAR(180) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(190) NOT NULL,
  state VARCHAR(120) NOT NULL,
  territory VARCHAR(180) NOT NULL,
  experience_years INT DEFAULT 0,
  warehouse_area INT DEFAULT 0,
  investment_capacity VARCHAR(120) DEFAULT NULL,
  sales_team_size INT DEFAULT 0,
  experience_notes TEXT DEFAULT NULL,
  status ENUM('new','reviewing','approved','rejected') DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE newsletter (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL UNIQUE,
  status ENUM('active','unsubscribed') DEFAULT 'active',
  subscribed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE testimonials (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  role VARCHAR(180) DEFAULT NULL,
  text TEXT NOT NULL,
  rating TINYINT UNSIGNED DEFAULT 5,
  is_active TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE blogs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(180) NOT NULL UNIQUE,
  title VARCHAR(220) NOT NULL,
  category VARCHAR(120) DEFAULT NULL,
  image VARCHAR(500) DEFAULT NULL,
  excerpt TEXT DEFAULT NULL,
  content LONGTEXT NOT NULL,
  status ENUM('draft','published') DEFAULT 'draft',
  published_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FULLTEXT INDEX ft_blog_search (title,excerpt,content)
) ENGINE=InnoDB;

CREATE TABLE gallery (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(100) NOT NULL,
  title VARCHAR(180) NOT NULL,
  image VARCHAR(500) NOT NULL,
  video_url VARCHAR(500) DEFAULT NULL,
  is_active TINYINT(1) DEFAULT 1,
  sort_order INT DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE support_tickets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_number VARCHAR(40) NOT NULL UNIQUE,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  order_number VARCHAR(40) DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) DEFAULT NULL,
  phone VARCHAR(30) NOT NULL,
  issue_type VARCHAR(120) NOT NULL,
  priority VARCHAR(30) DEFAULT 'Normal',
  message TEXT NOT NULL,
  status ENUM('open','in_progress','resolved','closed') DEFAULT 'open',
  admin_notes TEXT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ticket_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED DEFAULT NULL,
  name VARCHAR(120) NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  title VARCHAR(180) DEFAULT NULL,
  review TEXT DEFAULT NULL,
  status ENUM('pending','approved','rejected') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_review_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_review_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE coupons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL UNIQUE,
  type ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
  value DECIMAL(10,2) NOT NULL,
  minimum_order DECIMAL(12,2) DEFAULT 0,
  starts_at DATETIME DEFAULT NULL,
  expires_at DATETIME DEFAULT NULL,
  usage_limit INT DEFAULT NULL,
  used_count INT DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(120) NOT NULL UNIQUE,
  setting_value TEXT DEFAULT NULL,
  setting_group VARCHAR(80) DEFAULT 'general',
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE admins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('super_admin','manager','editor') DEFAULT 'manager',
  status ENUM('active','inactive') DEFAULT 'active',
  last_login_at DATETIME DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS=1;


-- Seed categories
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (1,'floor-care','Floor Care','fa-broom','Daily and deep-cleaning solutions for shiny, fresh floors.',1,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (2,'bathroom-toilet','Bathroom & Toilet','fa-toilet','Quick-action cleaners and tools for hygienic washrooms.',2,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (3,'hygiene-personal-care','Hygiene & Personal Care','fa-hands-bubbles','Everyday hygiene products for homes, offices and institutions.',3,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (4,'kitchen-laundry','Kitchen & Laundry','fa-kitchen-set','Powerful dishwashing and fabric-cleaning essentials.',4,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (5,'tools-accessories','Tools & Accessories','fa-toolbox','Mops, brushes, wipers, bottles and cleaning accessories.',5,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (6,'waste-management','Waste Management','fa-trash-can','Garbage bags and rolls in practical sizes and variants.',6,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (7,'chemicals-polish','Chemicals & Polish','fa-flask','Special-purpose powders, compounds and maintenance chemicals.',7,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (8,'refills-cloths','Refills & Cloths','fa-recycle','Replacement mop refills and reusable cleaning cloths.',8,1);
INSERT INTO categories (id,slug,name,icon,description,sort_order,is_active) VALUES (9,'combo-packs','Combo Packs','fa-boxes-stacked','Value packs designed for complete cleaning and hygiene needs.',9,1);

-- Seed products extracted from the uploaded brochure plus professional descriptions
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (1,1,'White Perfumed Phenyl','white-perfumed-phenyl','SH-FC-001','Strong perfumed phenyl formulated to leave floors clean with a fresh fragrance.','Strong perfumed phenyl formulated to leave floors clean with a fresh fragrance. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',120.0,'assets/images/products/white-perfumed-phenyl.webp','["assets/images/products/white-perfumed-phenyl.webp"]','["Strong cleaning action","Perfumed freshness","Suitable for routine floor care"]','["Helps maintain fresh-smelling spaces","Supports regular hygiene routines","Easy for commercial and household use"]','["Dilute as directed on the pack or use according to the cleaning requirement.","Apply with a mop on compatible floor surfaces.","Keep out of reach of children."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-FC-001","Form":"Ready-to-use / as specified","Application":"Floor Care","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'Brochure Featured',4.6,19,1,1);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (2,2,'Toilet Cleaner','toilet-cleaner','SH-BT-002','Quick-action toilet cleaner designed to remove tough stains and fight unpleasant odours.','Quick-action toilet cleaner designed to remove tough stains and fight unpleasant odours. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',180.0,'assets/images/products/toilet-cleaner.webp','["assets/images/products/toilet-cleaner.webp"]','["Removes tough stains","Cleans and freshens","Helps fight odours"]','["Improves washroom hygiene","Targets bowl stains","Leaves a fresher toilet area"]','["Apply under the toilet rim and on stained areas.","Allow contact time, brush thoroughly and flush.","Do not mix with other chemicals."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-BT-002","Form":"Ready-to-use / as specified","Application":"Bathroom & Toilet","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'5X Max Cleaning',4.6,20,1,2);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (3,1,'Disinfectant Floor Cleaner','disinfectant-floor-cleaner','SH-FC-003','Floor cleaner for shiny-looking surfaces, fresh fragrance and everyday dirt removal.','Floor cleaner for shiny-looking surfaces, fresh fragrance and everyday dirt removal. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',230.0,'assets/images/products/disinfectant-floor-cleaner.webp','["assets/images/products/disinfectant-floor-cleaner.webp"]','["Shiny clean finish","Fresh fragrance","Dirt-dissolving action"]','["Supports cleaner floors","Suitable for routine mopping","Freshens indoor spaces"]','["Add the recommended quantity to a bucket of water.","Mop the floor evenly and allow it to air-dry.","Test on a small area before first use."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-FC-003","Form":"Ready-to-use / as specified","Application":"Floor Care","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'Popular',4.6,21,1,3);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (4,2,'Bathroom Cleaner','bathroom-cleaner','SH-BT-004','Easy-to-use bathroom cleaner with quick action for tiles, basins and compatible surfaces.','Easy-to-use bathroom cleaner with quick action for tiles, basins and compatible surfaces. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',200.0,'assets/images/products/bathroom-cleaner.webp','["assets/images/products/bathroom-cleaner.webp"]','["Easy to use","Quick action","Better cleaning performance"]','["Helps loosen bathroom grime","Suitable for routine maintenance","Works with cloth or brush application"]','["Apply on the target surface.","Leave briefly, scrub or wipe, then rinse thoroughly.","Avoid use on sensitive stone without testing."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-BT-004","Form":"Ready-to-use / as specified","Application":"Bathroom & Toilet","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'Quick Action',4.6,22,1,4);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (5,3,'Glass Cleaner','glass-cleaner','SH-HY-005','Surface cleaner for glass, mirrors and other compatible smooth surfaces.','Surface cleaner for glass, mirrors and other compatible smooth surfaces. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',270.0,'assets/images/products/glass-cleaner.webp','["assets/images/products/glass-cleaner.webp"]','["Fast wipe-off","Convenient spray application","Suitable for mirrors and glass"]','["Helps reduce visible smudges","Supports a clear finish","Useful in homes and offices"]','["Spray lightly on the surface or cloth.","Wipe with a clean microfiber cloth.","Do not spray near electrical connections."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-HY-005","Form":"Ready-to-use / as specified","Application":"Hygiene & Personal Care","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'',4.6,23,1,5);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (6,3,'Room Freshener','room-freshener','SH-HY-006','Room freshening solution for commercial and household indoor spaces.','Room freshening solution for commercial and household indoor spaces. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',600.0,'assets/images/products/room-freshener.webp','["assets/images/products/room-freshener.webp"]','["Fresh fragrance","Bulk pack option","Easy to dispense"]','["Helps refresh indoor areas","Suitable for routine housekeeping","Useful across multiple room types"]','["Use with a compatible spray bottle.","Spray away from the face and food.","Ventilate the room as needed."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-HY-006","Form":"Ready-to-use / as specified","Application":"Hygiene & Personal Care","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,24,1,6);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (7,3,'Body Wash','body-wash','SH-HY-007','Bulk-format body wash for hospitality, institutions and refill applications.','Bulk-format body wash for hospitality, institutions and refill applications. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',550.0,'assets/images/products/body-wash.webp','["assets/images/products/body-wash.webp"]','["Convenient bulk size","Easy refill format","Everyday cleansing use"]','["Supports dispenser refilling","Suitable for hospitality use","Economical bulk packaging"]','["Dispense a small amount on wet skin.","Lather and rinse thoroughly.","External use only."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-HY-007","Form":"Ready-to-use / as specified","Application":"Hygiene & Personal Care","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,25,1,7);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (8,3,'Hand Wash','hand-wash','SH-HY-008','Liquid hand wash supplied in practical refill sizes for routine hand hygiene.','Liquid hand wash supplied in practical refill sizes for routine hand hygiene. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',250.0,'assets/images/products/hand-wash.webp','["assets/images/products/hand-wash.webp"]','["Refill-friendly","Liquid format","Suitable for frequent use"]','["Supports handwashing routines","Works with standard dispensers","Convenient for high-use locations"]','["Dispense onto wet hands.","Rub thoroughly, including between fingers, then rinse.","Store in a cool place."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-HY-008","Form":"Ready-to-use / as specified","Application":"Hygiene & Personal Care","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'',4.6,26,1,8);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (9,3,'Hair Shampoo','hair-shampoo','SH-HY-009','Bulk shampoo for hospitality, institutional and refill requirements.','Bulk shampoo for hospitality, institutional and refill requirements. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',550.0,'assets/images/products/hair-shampoo.webp','["assets/images/products/hair-shampoo.webp"]','["Bulk packaging","Convenient refill use","Liquid cleansing formula"]','["Useful for hospitality supplies","Reduces frequent small-pack replacement","Easy dispensing"]','["Apply a suitable amount to wet hair.","Massage gently and rinse thoroughly.","Avoid contact with eyes."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-HY-009","Form":"Ready-to-use / as specified","Application":"Hygiene & Personal Care","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,27,1,9);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (10,4,'Dish Wash','dish-wash','SH-KL-010','Liquid dish wash for utensils and routine kitchen cleaning.','Liquid dish wash for utensils and routine kitchen cleaning. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',250.0,'assets/images/products/dish-wash.webp','["assets/images/products/dish-wash.webp"]','["Grease-focused cleaning","Liquid format","Suitable for everyday utensils"]','["Helps clean oily residue","Easy to dilute or dispense","Useful for household and commercial kitchens"]','["Apply a small quantity to a wet scrubber.","Clean utensils and rinse thoroughly with potable water.","Keep away from children."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-KL-010","Form":"Ready-to-use / as specified","Application":"Kitchen & Laundry","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'',4.6,28,1,10);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (11,4,'Liquid Detergent','liquid-detergent','SH-KL-011','Liquid detergent for routine fabric washing and laundry operations.','Liquid detergent for routine fabric washing and laundry operations. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',280.0,'assets/images/products/liquid-detergent.webp','["assets/images/products/liquid-detergent.webp"]','["Liquid formula","Bulk refill option","Suitable for regular laundry"]','["Easy measurement","Mixes quickly with water","Convenient for repeated use"]','["Use the quantity recommended for the load size.","Follow garment care labels.","Rinse fabrics thoroughly."]','["2 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-KL-011","Form":"Ready-to-use / as specified","Application":"Kitchen & Laundry","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,29,1,11);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (12,7,'Phenyl Compound','phenyl-compound','SH-CP-012','Concentrated phenyl compound intended for trained dilution and cleaning preparation.','Concentrated phenyl compound intended for trained dilution and cleaning preparation. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',350.0,'assets/images/products/phenyl-compound.webp','["assets/images/products/phenyl-compound.webp"]','["Concentrated format","Bulk cleaning input","Professional-use product"]','["Supports economical dilution","Suitable for housekeeping supply operations","Compact concentrate format"]','["Dilute only according to supplied technical guidance.","Wear suitable protective equipment.","Do not mix with incompatible chemicals."]','["1 L","5 L"]','{"Brand":"ShineOn","SKU":"SH-CP-012","Form":"Ready-to-use / as specified","Application":"Chemicals & Polish","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'Professional Use',4.3,30,1,12);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (13,5,'Full Size Dry Mop','full-size-dry-mop','SH-TA-013','Full-size dry mop for dust collection and routine floor maintenance.','Full-size dry mop for dust collection and routine floor maintenance. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',580.0,'assets/images/products/full-size-dry-mop.webp','["assets/images/products/full-size-dry-mop.webp"]','["Wide cleaning head","Reusable design","Suitable for dry floor care"]','["Covers larger areas efficiently","Reduces loose dust","Replaceable refill support"]','["Attach a compatible dry refill.","Move across the floor in overlapping passes.","Clean or replace the refill after use."]','["Full Size"]','{"Brand":"ShineOn","SKU":"SH-TA-013","Form":"Ready-to-use / as specified","Application":"Tools & Accessories","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,31,1,13);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (14,5,'Full Size Wet Mop','full-size-wet-mop','SH-TA-014','Full-size wet mop for daily mopping in homes, offices and commercial spaces.','Full-size wet mop for daily mopping in homes, offices and commercial spaces. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',280.0,'assets/images/products/full-size-wet-mop.webp','["assets/images/products/full-size-wet-mop.webp"]','["Practical handle","Wet-cleaning compatible","Reusable mop system"]','["Supports routine mopping","Suitable for multiple floor areas","Easy refill replacement"]','["Fit the wet mop refill securely.","Use with a compatible cleaning solution.","Rinse and dry after use."]','["Full Size"]','{"Brand":"ShineOn","SKU":"SH-TA-014","Form":"Ready-to-use / as specified","Application":"Tools & Accessories","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'',4.6,32,1,14);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (15,5,'Spray Bottle','spray-bottle','SH-TA-015','Reusable spray bottle for dispensing compatible cleaning liquids.','Reusable spray bottle for dispensing compatible cleaning liquids. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',40.0,'assets/images/products/spray-bottle.webp','["assets/images/products/spray-bottle.webp"]','["Trigger spray","Reusable container","Portable size"]','["Improves controlled application","Suitable for multiple cleaning tasks","Easy to refill"]','["Fill only with compatible products.","Label the bottle clearly.","Never mix chemicals inside the bottle."]','["Standard"]','{"Brand":"ShineOn","SKU":"SH-TA-015","Form":"Ready-to-use / as specified","Application":"Tools & Accessories","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,33,1,15);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (16,8,'Microfiber Cloth','microfiber-cloth','SH-RC-016','Reusable microfiber cloth for wiping, dusting and surface finishing.','Reusable microfiber cloth for wiping, dusting and surface finishing. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',NULL,'assets/images/products/microfiber-cloth.webp','["assets/images/products/microfiber-cloth.webp"]','["Soft microfiber construction","Reusable","Multipurpose wiping"]','["Helps capture dust","Suitable for glass and surfaces","Can reduce paper-wipe use"]','["Use dry for dusting or damp for wiping.","Wash separately after use.","Avoid fabric softener where possible."]','["Standard","Bulk Pack"]','{"Brand":"ShineOn","SKU":"SH-RC-016","Form":"Ready-to-use / as specified","Application":"Refills & Cloths","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,34,1,16);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (17,6,'Jumbo Garbage Bags','jumbo-garbage-bags','SH-WM-017','Jumbo garbage bags offered in black and coloured variants for waste handling.','Jumbo garbage bags offered in black and coloured variants for waste handling. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',110.0,'assets/images/products/jumbo-garbage-bags.webp','["assets/images/products/jumbo-garbage-bags.webp"]','["Black and coloured options","Jumbo capacity","Convenient disposal"]','["Supports waste segregation","Suitable for commercial use","Strong utility format"]','["Select the correct size for the bin.","Do not overfill with sharp or hazardous waste.","Tie securely before disposal."]','["Black ₹110","Coloured ₹130"]','{"Brand":"ShineOn","SKU":"SH-WM-017","Form":"Ready-to-use / as specified","Application":"Waste Management","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'',4.6,35,1,17);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (18,6,'Garbage Rolls','garbage-rolls','SH-WM-018','Garbage bag rolls available in multiple sizes for different bins and applications.','Garbage bag rolls available in multiple sizes for different bins and applications. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',NULL,'assets/images/products/garbage-rolls.webp','["assets/images/products/garbage-rolls.webp"]','["Multiple dimensions","Roll format","Easy storage"]','["Choose a size to match the bin","Quick bag replacement","Suitable for routine waste collection"]','["Tear one bag along the perforation.","Fit it securely inside the bin.","Dispose according to local waste rules."]','["17×19","19×21","24×32","29×39","30×50"]','{"Brand":"ShineOn","SKU":"SH-WM-018","Form":"Ready-to-use / as specified","Application":"Waste Management","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,36,1,18);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (19,7,'Steel Polish Powder','steel-polish-powder','SH-CP-019','Special-purpose powder for cleaning compatible steel surfaces.','Special-purpose powder for cleaning compatible steel surfaces. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',100.0,'assets/images/products/steel-polish-powder.webp','["assets/images/products/steel-polish-powder.webp"]','["Powder format","Targeted surface care","Professional utility product"]','["Helps maintain steel surfaces","Economical application","Useful for housekeeping teams"]','["Follow pack directions and test first.","Use gloves and avoid inhaling dust.","Rinse or wipe the surface completely."]','["Standard Pack"]','{"Brand":"ShineOn","SKU":"SH-CP-019","Form":"Ready-to-use / as specified","Application":"Chemicals & Polish","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,37,1,19);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (20,7,'Wooden Polish Powder','wooden-polish-powder','SH-CP-020','Special-purpose polish powder for compatible wooden surface maintenance.','Special-purpose polish powder for compatible wooden surface maintenance. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',100.0,'assets/images/products/wooden-polish-powder.webp','["assets/images/products/wooden-polish-powder.webp"]','["Surface-care powder","Compact pack","Targeted application"]','["Supports wooden surface upkeep","Useful for periodic maintenance","Easy to store"]','["Test on an unseen area first.","Apply only as directed.","Keep the product dry and sealed."]','["Standard Pack"]','{"Brand":"ShineOn","SKU":"SH-CP-020","Form":"Ready-to-use / as specified","Application":"Chemicals & Polish","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,38,1,20);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (21,7,'Caustic Soda','caustic-soda','SH-CP-021','Industrial chemical supplied for trained professional use only.','Industrial chemical supplied for trained professional use only. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',90.0,'assets/images/products/caustic-soda.webp','["assets/images/products/caustic-soda.webp"]','["Industrial-use chemical","Strong alkaline material","Controlled application"]','["Useful in authorised industrial processes","Available through inquiry","Technical guidance recommended"]','["Professional use only.","Wear full protective equipment.","Never mix with acids; follow the SDS and local regulations."]','["Standard Pack"]','{"Brand":"ShineOn","SKU":"SH-CP-021","Form":"Ready-to-use / as specified","Application":"Chemicals & Polish","Country of Origin":"India","Support":"Call 9244610069"}','Caustic soda (sodium hydroxide). Exact grade and concentration must be confirmed before purchase.','assets/brochure/ShineOn-Brochure.pdf',100,0,'Restricted Handling',4.3,39,1,21);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (22,5,'Bathroom Brushes','bathroom-brushes','SH-TA-022','Assorted brushes for washroom, tile, corner and fixture cleaning.','Assorted brushes for washroom, tile, corner and fixture cleaning. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',NULL,'assets/images/products/bathroom-brushes.webp','["assets/images/products/bathroom-brushes.webp"]','["Multiple brush types","Manual scrubbing support","Reusable tools"]','["Reaches different washroom areas","Supports targeted scrubbing","Suitable for housekeeping kits"]','["Use a dedicated brush for each cleaning zone.","Rinse and dry after use.","Store hygienically."]','["Various Types"]','{"Brand":"ShineOn","SKU":"SH-TA-022","Form":"Ready-to-use / as specified","Application":"Tools & Accessories","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,40,1,22);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (23,5,'Hockey Brush','hockey-brush','SH-TA-023','Angled utility brush for floor, corner and hard-surface scrubbing.','Angled utility brush for floor, corner and hard-surface scrubbing. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',NULL,'assets/images/products/hockey-brush.webp','["assets/images/products/hockey-brush.webp"]','["Angled shape","Firm manual grip","Utility cleaning"]','["Improves reach in corners","Suitable for targeted scrubbing","Reusable"]','["Apply a compatible cleaner to the area.","Scrub using controlled pressure.","Rinse the brush thoroughly after use."]','["Standard"]','{"Brand":"ShineOn","SKU":"SH-TA-023","Form":"Ready-to-use / as specified","Application":"Tools & Accessories","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,41,1,23);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (24,5,'Phool Jhadu','phool-jhadu','SH-TA-024','Traditional soft broom available in two price variants for daily sweeping.','Traditional soft broom available in two price variants for daily sweeping. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',120.0,'assets/images/products/phool-jhadu.webp','["assets/images/products/phool-jhadu.webp"]','["Lightweight","Everyday sweeping","Two variants"]','["Suitable for indoor dust removal","Simple manual operation","Easy storage"]','["Sweep on dry floors.","Shake out dust after use.","Store in a dry area."]','["₹120 Variant","₹170 Variant"]','{"Brand":"ShineOn","SKU":"SH-TA-024","Form":"Ready-to-use / as specified","Application":"Tools & Accessories","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,0,'',4.3,42,1,24);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (25,9,'Cleaning Combo – 5 L','cleaning-combo-5l','SH-CB-025','Value combo containing phenyl, floor cleaner, toilet cleaner and bathroom cleaner.','Value combo containing phenyl, floor cleaner, toilet cleaner and bathroom cleaner. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',700.0,'assets/images/products/cleaning-combo-5l.webp','["assets/images/products/cleaning-combo-5l.webp"]','["Four cleaning products","5 L pack configuration","Value bundle"]','["Covers major floor and washroom tasks","Simplifies bulk purchasing","Suitable for institutions and businesses"]','["Use each product according to its own label instructions.","Store products separately with caps closed.","Do not mix the individual products."]','["5 L Combo"]','{"Brand":"ShineOn","SKU":"SH-CB-025","Form":"Ready-to-use / as specified","Application":"Combo Packs","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'Value Pack',4.6,43,1,25);
INSERT INTO products (id,category_id,name,slug,sku,short_description,description,price,image,gallery,features,benefits,`usage`,sizes,specifications,ingredients,brochure,stock,featured,badge,rating,review_count,is_active,sort_order) VALUES (26,9,'Hygiene Combo – 5 L','hygiene-combo-5l','SH-CB-026','Bulk hygiene combo containing glass cleaner, room freshener, body wash and hand wash.','Bulk hygiene combo containing glass cleaner, room freshener, body wash and hand wash. Developed for practical everyday use across homes, offices, retail spaces and institutional environments.',1500.0,'assets/images/products/hygiene-combo-5l.webp','["assets/images/products/hygiene-combo-5l.webp"]','["Four hygiene products","5 L pack configuration","Commercial refill bundle"]','["Useful for offices and hospitality","Convenient bulk purchase","Supports multiple housekeeping needs"]','["Use each product only for its intended application.","Follow the individual pack instructions.","Store away from heat and direct sunlight."]','["5 L Combo"]','{"Brand":"ShineOn","SKU":"SH-CB-026","Form":"Ready-to-use / as specified","Application":"Combo Packs","Country of Origin":"India","Support":"Call 9244610069"}','Formulation details and safety documentation are available on request.','assets/brochure/ShineOn-Brochure.pdf',100,1,'Bulk Value',4.6,44,1,26);

-- Seed demo testimonials (replace with verified customer feedback)
INSERT INTO testimonials (name,role,text,rating,is_active,sort_order) VALUES ('Retail Partner','Demo testimonial — replace in admin','The broad product range makes it easier to source daily cleaning essentials from one supplier.',5,1,1);
INSERT INTO testimonials (name,role,text,rating,is_active,sort_order) VALUES ('Facility Supervisor','Demo testimonial — replace in admin','Bulk packs and practical cleaning tools are useful for routine housekeeping requirements.',5,1,2);
INSERT INTO testimonials (name,role,text,rating,is_active,sort_order) VALUES ('Local Business Customer','Demo testimonial — replace in admin','The product catalog is easy to understand and the phone support is convenient.',4,1,3);

-- Seed blog posts
INSERT INTO blogs (id,slug,title,category,image,excerpt,content,status,published_at) VALUES (1,'daily-cleaning-checklist','A Practical Daily Cleaning Checklist for Workplaces','Cleaning Tips','assets/images/products/disinfectant-floor-cleaner.webp','Build a simple routine for entrances, floors, washrooms and high-touch surfaces.','A reliable cleaning routine begins with a clear sequence. Start with waste collection, then dust high surfaces, clean touchpoints, mop floors and finish with washroom inspection. Use separate tools for separate zones and keep every chemical clearly labelled.','published','2026-06-10 09:00:00');
INSERT INTO blogs (id,slug,title,category,image,excerpt,content,status,published_at) VALUES (2,'choose-right-mop','How to Choose the Right Mop and Refill','Product Guide','assets/images/products/full-size-wet-mop.webp','Dry mops, wet mops and replacement refills serve different cleaning jobs.','Dry mops are useful for collecting loose dust before wet cleaning. Wet mops are used with compatible solutions to remove soil. Select a head size that matches the area, inspect handles regularly and wash reusable refills after each shift.','published','2026-05-22 09:00:00');
INSERT INTO blogs (id,slug,title,category,image,excerpt,content,status,published_at) VALUES (3,'safe-chemical-storage','Seven Rules for Safer Cleaning Chemical Storage','Safety','assets/images/products/caustic-soda.webp','Simple storage controls help reduce spills, mixing errors and accidental exposure.','Keep products in their original labelled containers, separate incompatible chemicals, provide ventilation, restrict access, maintain safety data sheets, use spill trays and train staff on emergency procedures.','published','2026-04-18 09:00:00');

-- Seed gallery
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Brochure','ShineOn Company Cover','assets/images/brochure/cover.webp',1,1);
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Catalog','Refills and Accessories','assets/images/brochure/catalog-refills.webp',1,2);
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Catalog','Other Products','assets/images/brochure/catalog-other-products.webp',1,3);
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Catalog','Cleaning and Hygiene Combos','assets/images/brochure/catalog-combos.webp',1,4);
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Products','White Perfumed Phenyl','assets/images/brochure/white-perfumed-phenyl.webp',1,5);
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Products','Toilet Cleaner','assets/images/brochure/toilet-cleaner.webp',1,6);
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Products','Disinfectant Floor Cleaner','assets/images/brochure/floor-cleaner.webp',1,7);
INSERT INTO gallery (type,title,image,is_active,sort_order) VALUES ('Products','Bathroom Cleaner','assets/images/brochure/bathroom-cleaner.webp',1,8);

-- Demo coupon used by the front-end sample
INSERT INTO coupons (code,type,value,minimum_order,is_active) VALUES ('SHINE10','percent',10,0,1);

-- Business settings: replace placeholders with verified company details
INSERT INTO settings (setting_key,setting_value,setting_group) VALUES
('company_name','ShineOn','general'),
('tagline','Cleaner. Brighter. Better','general'),
('phone','9244610069','contact'),
('whatsapp','919244610069','contact'),
('email','hello@shineonclean.in','contact'),
('address','Indore, Madhya Pradesh, India (replace with exact office address)','contact'),
('working_hours','Monday-Saturday, 9:00 AM-7:00 PM','contact'),
('gst_rate','18','commerce'),
('shipping_flat','80','commerce'),
('free_shipping_minimum','999','commerce');

-- Default local administrator
-- Email: admin@shineon.local
-- Password: ShineOn@123
-- Change immediately after first login.
INSERT INTO admins (name,email,password_hash,role,status)
VALUES ('ShineOn Administrator','admin@shineon.local','$2y$12$Pw18t5/MUVfYjpVZFEFQNucoYgwAZL7ibCgKW8yGq0UlcUfrDEZn2','super_admin','active');
