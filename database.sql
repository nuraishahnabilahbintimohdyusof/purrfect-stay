USE purrfect_stay;

CREATE TABLE IF NOT EXISTS users (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(20) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('USER','ADMIN') NOT NULL DEFAULT 'USER',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cats (
  cat_id INT AUTO_INCREMENT PRIMARY KEY,
  owner_id INT NOT NULL,
  name VARCHAR(50) NOT NULL,
  breed VARCHAR(50),
  age INT NOT NULL,
  colour VARCHAR(30),
  gender ENUM('Female','Male') NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (owner_id) REFERENCES users(user_id),
  INDEX idx_cats_owner (owner_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS room_types (
  room_type_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(30) NOT NULL UNIQUE,
  min_cats INT NOT NULL,
  max_cats INT NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  total_rooms INT NOT NULL,
  features VARCHAR(150)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS services (
  service_id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL UNIQUE,
  price DECIMAL(8,2) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservations (
  res_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  room_type_id INT NOT NULL,
  room_label VARCHAR(20),
  res_date DATE NOT NULL,
  num_cats INT NOT NULL,
  total_price DECIMAL(8,2) NOT NULL,
  status ENUM('APPROVED','CHECKED-OUT','CANCELLED') NOT NULL DEFAULT 'APPROVED',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  FOREIGN KEY (room_type_id) REFERENCES room_types(room_type_id),
  INDEX idx_res_user (user_id),
  INDEX idx_res_status (status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reservation_services (
  rs_id INT AUTO_INCREMENT PRIMARY KEY,
  res_id INT NOT NULL,
  cat_id INT NOT NULL,
  service_id INT NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  FOREIGN KEY (res_id) REFERENCES reservations(res_id),
  FOREIGN KEY (cat_id) REFERENCES cats(cat_id),
  FOREIGN KEY (service_id) REFERENCES services(service_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  payment_id INT AUTO_INCREMENT PRIMARY KEY,
  res_id INT NOT NULL,
  user_id INT NOT NULL,
  amount DECIMAL(8,2) NOT NULL,
  status ENUM('PAID','FAILED') NOT NULL,
  paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (res_id) REFERENCES reservations(res_id),
  FOREIGN KEY (user_id) REFERENCES users(user_id),
  INDEX idx_pay_user (user_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS cancellations (
  cancel_id INT AUTO_INCREMENT PRIMARY KEY,
  res_id INT NOT NULL,
  cancel_date DATE NOT NULL,
  refund_amount DECIMAL(8,2) NOT NULL DEFAULT 0,
  reason VARCHAR(255),
  FOREIGN KEY (res_id) REFERENCES reservations(res_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS feedback (
  feedback_id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(50) NOT NULL,
  rating DECIMAL(2,1) NOT NULL CHECK (rating BETWEEN 0 AND 5),
  comment VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(user_id)
) ENGINE=InnoDB;

INSERT INTO room_types (name, min_cats, max_cats, price, total_rooms, features) VALUES
('Standard',1,1,30.00,25,'Basic room, meals, litter'),
('Deluxe',1,2,50.00,10,'Aircond, Larger room, toys'),
('Family',2,3,80.00,10,'Aircond, Private Space, play area'),
('VIP',1,1,120.00,5,'Aircond, Grooming + Photo Updates');

INSERT INTO services (name, price) VALUES
('Grooming',50.00),
('Flea & Tick Treatment',100.00),
('Basic Medical Check-up',150.00);