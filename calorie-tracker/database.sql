-- ================================================
-- CALORIE TRACKER - DATABASE SCHEMA
-- ================================================

CREATE DATABASE IF NOT EXISTS calorie_tracker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE calorie_tracker;

-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50),
    last_name VARCHAR(50),
    age INT,
    gender ENUM('male', 'female') DEFAULT 'male',
    height_cm FLOAT,
    weight_kg FLOAT,
    activity_level ENUM('sedentary', 'light', 'moderate', 'active', 'very_active') DEFAULT 'moderate',
    goal ENUM('lose_weight', 'maintain', 'gain_weight') DEFAULT 'maintain',
    daily_calorie_goal INT DEFAULT 2000,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Food items database
CREATE TABLE foods (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    name_ar VARCHAR(100),
    name_fr VARCHAR(100),
    calories_per_100g FLOAT NOT NULL,
    protein_per_100g FLOAT DEFAULT 0,
    carbs_per_100g FLOAT DEFAULT 0,
    fat_per_100g FLOAT DEFAULT 0,
    fiber_per_100g FLOAT DEFAULT 0,
    category VARCHAR(50),
    is_custom BOOLEAN DEFAULT FALSE,
    user_id INT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Daily food logs
CREATE TABLE food_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    food_id INT NOT NULL,
    log_date DATE NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    quantity_g FLOAT NOT NULL,
    calories FLOAT NOT NULL,
    protein FLOAT DEFAULT 0,
    carbs FLOAT DEFAULT 0,
    fat FLOAT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
);

-- Weight tracking
CREATE TABLE weight_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    weight_kg FLOAT NOT NULL,
    log_date DATE NOT NULL,
    notes TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Meal plans
CREATE TABLE meal_plans (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    plan_name VARCHAR(100) NOT NULL,
    goal ENUM('lose_weight', 'maintain', 'gain_weight') NOT NULL,
    total_calories INT,
    duration_days INT DEFAULT 7,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Meal plan details
CREATE TABLE meal_plan_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    plan_id INT NOT NULL,
    day_number INT NOT NULL,
    meal_type ENUM('breakfast', 'lunch', 'dinner', 'snack') NOT NULL,
    food_id INT NOT NULL,
    quantity_g FLOAT NOT NULL,
    FOREIGN KEY (plan_id) REFERENCES meal_plans(id) ON DELETE CASCADE,
    FOREIGN KEY (food_id) REFERENCES foods(id) ON DELETE CASCADE
);

-- Exercise logs
CREATE TABLE exercise_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    exercise_name VARCHAR(100) NOT NULL,
    duration_minutes INT NOT NULL,
    calories_burned FLOAT NOT NULL,
    log_date DATE NOT NULL,
    exercise_type ENUM('cardio', 'strength', 'flexibility', 'sport', 'other') DEFAULT 'cardio',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ================================================
-- SEED DATA - Common Foods
-- ================================================
INSERT INTO foods (name, name_fr, calories_per_100g, protein_per_100g, carbs_per_100g, fat_per_100g, category) VALUES
('Chicken Breast', 'Blanc de poulet', 165, 31, 0, 3.6, 'protein'),
('Brown Rice', 'Riz complet', 216, 5, 45, 1.8, 'grains'),
('Banana', 'Banane', 89, 1.1, 23, 0.3, 'fruits'),
('Apple', 'Pomme', 52, 0.3, 14, 0.2, 'fruits'),
('Egg', 'Oeuf', 155, 13, 1.1, 11, 'protein'),
('Milk (whole)', 'Lait entier', 61, 3.2, 4.8, 3.3, 'dairy'),
('Greek Yogurt', 'Yaourt grec', 59, 10, 3.6, 0.4, 'dairy'),
('Salmon', 'Saumon', 208, 20, 0, 13, 'protein'),
('Broccoli', 'Brocoli', 34, 2.8, 7, 0.4, 'vegetables'),
('Sweet Potato', 'Patate douce', 86, 1.6, 20, 0.1, 'vegetables'),
('Oatmeal', 'Flocons d avoine', 389, 17, 66, 7, 'grains'),
('Almonds', 'Amandes', 579, 21, 22, 50, 'nuts'),
('Olive Oil', 'Huile d olive', 884, 0, 0, 100, 'fats'),
('White Bread', 'Pain blanc', 265, 9, 49, 3.2, 'grains'),
('Pasta', 'Pâtes', 131, 5, 25, 1.1, 'grains'),
('Orange', 'Orange', 47, 0.9, 12, 0.1, 'fruits'),
('Tuna (canned)', 'Thon en boîte', 116, 26, 0, 1, 'protein'),
('Cottage Cheese', 'Fromage blanc', 98, 11, 3.4, 4.3, 'dairy'),
('Spinach', 'Épinards', 23, 2.9, 3.6, 0.4, 'vegetables'),
('Lentils', 'Lentilles', 116, 9, 20, 0.4, 'legumes'),
('Chickpeas', 'Pois chiches', 164, 8.9, 27, 2.6, 'legumes'),
('Couscous', 'Couscous', 176, 6, 36, 0.3, 'grains'),
('Dates', 'Dattes', 277, 1.8, 75, 0.2, 'fruits'),
('Harissa', 'Harissa', 45, 1.5, 8, 1, 'condiments'),
('Olive (green)', 'Olive verte', 145, 1, 3.8, 15, 'fats'),
('Kafteji vegetables', 'Légumes kafteji', 60, 2, 10, 2, 'vegetables'),
('Brik pastry', 'Pâte à brik', 290, 8, 50, 7, 'grains'),
('Merguez', 'Merguez', 280, 14, 2, 24, 'protein'),
('Tuna sandwich', 'Sandwich thon', 220, 12, 28, 7, 'prepared'),
('Orange juice', 'Jus d orange', 45, 0.7, 10, 0.2, 'beverages');
