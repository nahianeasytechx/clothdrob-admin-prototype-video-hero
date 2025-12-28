CREATE TABLE roles (
  id INT(11) NOT NULL AUTO_INCREMENT,
  role_name VARCHAR(255) NOT NULL,
  created_at DATE NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
);

CREATE TABLE page_access (
  id INT(11) NOT NULL AUTO_INCREMENT,
  role_id INT(11) NOT NULL,
  dashboard INT(11) NOT NULL DEFAULT 1,
  product INT(11) NOT NULL DEFAULT 0,
  categories INT(11) NOT NULL DEFAULT 0,
  slider INT(11) NOT NULL DEFAULT 0,
  banner INT(11) NOT NULL DEFAULT 0,
  discounts INT(11) NOT NULL DEFAULT 0,
  coupons INT(11) NOT NULL DEFAULT 0,
  customers INT(11) NOT NULL DEFAULT 0,
  orders INT(11) NOT NULL DEFAULT 0,
  payments INT(11) NOT NULL DEFAULT 0,
  accounts INT(11) NOT NULL DEFAULT 0,
  inventory INT(11) DEFAULT 0,
  invoice INT(11) DEFAULT 0,
  courier INT(11) DEFAULT 0,
  history INT(11) DEFAULT 0,
  settings INT(11) DEFAULT 1,
  PRIMARY KEY (id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE admin_info (
  admin_id INT(11) NOT NULL AUTO_INCREMENT,
  admin_username VARCHAR(50) NOT NULL,
  admin_password VARCHAR(255) NOT NULL,
  admin_picture VARCHAR(255) DEFAULT NULL,
  role_id INT(11) NOT NULL,
  created_at DATE NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (admin_id),
  FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE TABLE user_info (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    user_fName VARCHAR(50) NOT NULL,
    user_lName VARCHAR(50) NOT NULL,
    user_phone VARCHAR(20) UNIQUE NOT NULL,
    user_email VARCHAR(100) UNIQUE NOT NULL,
    user_gender VARCHAR(20) NOT NULL,
    user_password VARCHAR(255) NOT NULL
);

CREATE TABLE main_category (
    main_ctg_id INT PRIMARY KEY AUTO_INCREMENT,
    main_ctg_name VARCHAR(100) UNIQUE NOT NULL,
    main_ctg_des TEXT,
    main_ctg_img VARCHAR(255),
    main_ctg_slug VARCHAR(255) NOT NULL
);

CREATE TABLE sub_category (
    sub_ctg_id INT PRIMARY KEY AUTO_INCREMENT,
    sub_ctg_name VARCHAR(100) UNIQUE NOT NULL,
    main_ctg_name VARCHAR(100) NOT NULL,
    sub_ctg_slug VARCHAR(255) NOT NULL
);

CREATE TABLE slider (
    slider_id INT PRIMARY KEY AUTO_INCREMENT,
    slider_img VARCHAR(255)
);

CREATE TABLE product_info (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    product_title VARCHAR(255) NOT NULL,
    product_purchase_price INT NOT NULL,
    product_regular_price INT NOT NULL,
    product_price INT NOT NULL,
    main_ctg_id INT NOT NULL,
    sub_ctg_id INT NOT NULL,
    available_stock INT NOT NULL,
    size_option VARCHAR(50),
    product_keyword VARCHAR(255),
    product_code VARCHAR(255),
    product_short_description TEXT,
    product_description TEXT,
    product_img1 VARCHAR(255),
    product_img2 VARCHAR(255),
    product_img3 VARCHAR(255),
    product_img4 VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    product_type TEXT NOT NULL,
    product_slug VARCHAR(255) NOT NULL,
    FOREIGN KEY (main_ctg_id) REFERENCES main_category(main_ctg_id) ON DELETE CASCADE,
    FOREIGN KEY (sub_ctg_id) REFERENCES sub_category(sub_ctg_id) ON DELETE CASCADE
);

CREATE TABLE order_info (
    order_no INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    user_full_name varchar(255) NOT NULL,
    user_phone VARCHAR(20) NOT NULL,
    user_email VARCHAR(100) NOT NULL,
    user_address TEXT NOT NULL,
    city_address VARCHAR(50) NOT NULL,
    user_division_id int(11) NOT NULL DEFAULT 0,
    user_district_id int(11) NOT NULL DEFAULT 0,
    user_thana_id int(11) NOT NULL DEFAULT 0,
    invoice_no VARCHAR(50) NOT NULL,
    product_id INT NOT NULL,
    product_title VARCHAR(255) NOT NULL,
    product_quantity INT NOT NULL,
    product_size VARCHAR(50) DEFAULT 'Default',
    total_price INT NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    order_note TEXT NOT NULL,
    order_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    order_status VARCHAR(50) DEFAULT 'Pending',
    order_visibility VARCHAR(50) DEFAULT 'Show',
    FOREIGN KEY (product_id) REFERENCES product_info(product_id) ON DELETE CASCADE
);

CREATE TABLE payment_info (
    serial_no INT PRIMARY KEY AUTO_INCREMENT,
    invoice_no VARCHAR(50) NOT NULL,
    order_no INT NOT NULL UNIQUE,
    order_status VARCHAR(50) DEFAULT 'Pending',
    order_visibility VARCHAR(50) DEFAULT 'Show',
    payment_method VARCHAR(50) NOT NULL,
    acc_number VARCHAR(50),
    transaction_id VARCHAR(50),
    payment_date DATETIME DEFAULT CURRENT_TIMESTAMP,
    payment_status VARCHAR(50) DEFAULT 'Unpaid',
    FOREIGN KEY (order_no) REFERENCES order_info(order_no) ON DELETE CASCADE
);

CREATE TABLE review_table (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    user_name VARCHAR(255) NOT NULL,
    user_rating INT NOT NULL CHECK (user_rating BETWEEN 1 AND 5),
    user_review TEXT NOT NULL,
    datetime INT NOT NULL,
    FOREIGN KEY (product_id) REFERENCES product_info(product_id) ON DELETE CASCADE
);

CREATE TABLE coupon (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_name VARCHAR(255) NOT NULL,
    coupon_code VARCHAR(100) NOT NULL UNIQUE,
    coupon_discount VARCHAR(50) NOT NULL,
    free_shipping TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE discount (
    id INT AUTO_INCREMENT PRIMARY KEY,
    purchase_amount VARCHAR(50) NOT NULL,
    discount_amount VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE order_discount_list (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) NOT NULL,
    total_order_amount VARCHAR(50) NOT NULL,
    total_discount_amount VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE product_size_list (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size VARCHAR(50) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES product_info(product_id) ON DELETE CASCADE
);

CREATE TABLE themes (
  id int(11) NOT NULL,
  text_color varchar(255) DEFAULT NULL,
  button_color varchar(255) DEFAULT NULL,
  button_text_color varchar(255) DEFAULT NULL,
  button_hover_color varchar(255) DEFAULT NULL,
  navbar_color varchar(255) DEFAULT NULL,
  navbar_text_color varchar(255) DEFAULT NULL,
  indicator_color varchar(255) DEFAULT NULL,
  search_btn_color varchar(255) DEFAULT NULL,
  search_btn_text_color varchar(255) DEFAULT NULL,
  search_btn_hover_color varchar(255) DEFAULT NULL,
  subscribe_btn_color varchar(255) DEFAULT NULL
);

CREATE TABLE footer_info (
  id int(11) NOT NULL,
  about_us text NOT NULL,
  contact_us text NOT NULL,
  faq text NOT NULL,
  terms_of_use text NOT NULL,
  privacy_policy text NOT NULL,
  shipping_delivery text NOT NULL
);

CREATE TABLE website_info (
  id int(11) NOT NULL,
  name varchar(50) NOT NULL,
  logo varchar(255) NOT NULL,
  logo_size varchar(50) NOT NULL,
  fav varchar(255) NOT NULL,
  address text NOT NULL,
  inside_location text NOT NULL,
  inside_delivery_charge int(11) NOT NULL,
  outside_delivery_charge int(11) NOT NULL,
  phone varchar(15) NOT NULL,
  wp_api_num varchar(15) NOT NULL,
  acc_num varchar(15) NOT NULL,
  email varchar(100) NOT NULL,
  fb_link varchar(255) NOT NULL,
  insta_link varchar(255) NOT NULL,
  twitter_link varchar(255) NOT NULL,
  yt_link varchar(255) NOT NULL,
  location varchar(255) NOT NULL,
  vdo_location varchar(255) NOT NULL,
  banner_one varchar(255) NOT NULL,
  banner_two varchar(255) NOT NULL,
  shop_banner varchar(255) NOT NULL,
  about_banner varchar(255) NOT NULL,
  contact_banner varchar(255) NOT NULL,
  faq_banner varchar(255) NOT NULL,
  term_banner varchar(255) NOT NULL,
  privacy_banner varchar(255) NOT NULL,
  shipping_banner varchar(255) NOT NULL,
  top_banner_ad_content TEXT NOT NULL
);

------ Accounts -------------
CREATE TABLE expense_category (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(255) NOT NULL UNIQUE,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE expense_info (
    expense_id INT AUTO_INCREMENT PRIMARY KEY,
    expense_title VARCHAR(255) NOT NULL,
    expense_category VARCHAR(100) NOT NULL,
    expense_amount DECIMAL(10, 2) NOT NULL,
    expense_description TEXT,
    expense_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
----------------------------

CREATE TABLE parcel_info (
    parcel_id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) NOT NULL,
    tracking_code VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
)

CREATE TABLE steadfast_info (
  id INT AUTO_INCREMENT PRIMARY KEY,
  api_url text NOT NULL,
  api_key text NOT NULL,
  secret_key text NOT NULL
);


-- Landing Page Table
CREATE TABLE landing_pages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    product_id INT NOT NULL,
    product_slug VARCHAR(255) NOT NULL,
    home_title VARCHAR(255) NOT NULL,
    home_description TEXT NOT NULL,
    home_img VARCHAR(255) NOT NULL,
    feature_img VARCHAR(255) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES product_info(product_id) ON DELETE CASCADE
);

CREATE TABLE features (
  feature_id INT PRIMARY KEY AUTO_INCREMENT,
  product_id INT NOT NULL,
  feature_title varchar(255) NOT NULL,
  feature_description text NOT NULL,
  created_at timestamp NOT NULL DEFAULT current_timestamp(),
  FOREIGN KEY (product_id) REFERENCES product_info(product_id) ON DELETE CASCADE
);

CREATE TABLE reviews (
  review_id INT PRIMARY KEY AUTO_INCREMENT,
  product_id INT NOT NULL,
  review_image varchar(255) NOT NULL,
  FOREIGN KEY (product_id) REFERENCES product_info(product_id) ON DELETE CASCADE
);

CREATE TABLE gallery (
  image_id INT PRIMARY KEY AUTO_INCREMENT,
  product_id INT NOT NULL,
  gallery_image varchar(255) NOT NULL,
  FOREIGN KEY (product_id) REFERENCES product_info(product_id) ON DELETE CASCADE
);

CREATE TABLE customer_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    review_text TEXT DEFAULT NULL,
    ratings INT DEFAULT NULL CHECK (ratings BETWEEN 1 AND 5),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Bank info 
CREATE TABLE bank_information (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bank_name TEXT DEFAULT NULL,
    branch_name TEXT DEFAULT NULL,
    account_no INT NOT NULL,
    acc_holder_name TEXT DEFAULT NULL,
    routing_no INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);



-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 23, 2025 at 11:37 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `serat`
--

-- --------------------------------------------------------

--
-- Table structure for table `product_size_list`
--

CREATE TABLE `product_size_list` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(50) NOT NULL,
  `available_stock` int(11) DEFAULT 0,
  `purchase_price` int(11) NOT NULL DEFAULT 0,
  `regular_price` int(11) NOT NULL DEFAULT 0,
  `selling_price` int(11) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



--
-- Dumping data for table `product_size_list`
--



--
-- Indexes for dumped tables
--

--
-- Indexes for table `product_size_list`
--
ALTER TABLE `product_size_list`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `product_size_list`
--
ALTER TABLE `product_size_list`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=186;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `product_size_list`
--
ALTER TABLE `product_size_list`
  ADD CONSTRAINT `product_size_list_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `product_info` (`product_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- END




CREATE TABLE product_coins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    receiveable_coins INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_product_coins_product
        FOREIGN KEY (product_id)
        REFERENCES product_info(product_id)
        ON DELETE CASCADE
);
CREATE TABLE users_available_coin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    available_coins INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_users_available_coin_user
        FOREIGN KEY (user_id)
        REFERENCES user_info(user_id)
        ON DELETE CASCADE
);
CREATE TABLE reward_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    img VARCHAR(255),
    img2 VARCHAR(255),
    img3 VARCHAR(255),
    img4 VARCHAR(255),
    price_in_coins INT NOT NULL,
    available_stock INT NOT NULL DEFAULT 0,
    slug VARCHAR(255) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE reward_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_no VARCHAR(255) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    reward_product_id INT NOT NULL,
    city VARCHAR(255),
    shipping_address TEXT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    total_price_in_coins INT NOT NULL,
    order_status ENUM('Pending', 'Processing', 'Shipped', 'Completed', 'Canceled') 
        DEFAULT 'Pending',
    order_note TEXT,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_reward_orders_user
        FOREIGN KEY (user_id)
        REFERENCES user_info(user_id)
        ON DELETE CASCADE,

    CONSTRAINT fk_reward_orders_product
        FOREIGN KEY (reward_product_id)
        REFERENCES reward_products(id)
        ON DELETE CASCADE
);

