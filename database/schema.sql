-- Script de creación de base de datos para el sistema de Gimnasio
-- Este script crea las tablas en el SERVIDOR de base de datos PostgreSQL

-- Crear base de datos (ejecutar como superusuario)
-- CREATE DATABASE gimnasio_db;
-- \c gimnasio_db;

-- Tabla de Miembros
CREATE TABLE IF NOT EXISTS members (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    registration_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive', 'suspended')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Clases
CREATE TABLE IF NOT EXISTS classes (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    instructor VARCHAR(100) NOT NULL,
    schedule_time TIME NOT NULL,
    schedule_days VARCHAR(50) NOT NULL, -- Ej: 'Lunes, Miércoles, Viernes'
    capacity INTEGER NOT NULL CHECK (capacity > 0),
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Tipos de Membresía
CREATE TABLE IF NOT EXISTS membership_types (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_days INTEGER NOT NULL CHECK (duration_days > 0),
    description TEXT
);

-- Tabla de Pagos
CREATE TABLE IF NOT EXISTS payments (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    membership_type_id INTEGER NOT NULL REFERENCES membership_types(id),
    amount DECIMAL(10, 2) NOT NULL CHECK (amount >= 0),
    payment_date DATE NOT NULL DEFAULT CURRENT_DATE,
    payment_method VARCHAR(50) DEFAULT 'cash' CHECK (payment_method IN ('cash', 'card', 'transfer')),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insertar datos de ejemplo para tipos de membresía
INSERT INTO membership_types (name, price, duration_days, description) VALUES
    ('Mensual', 50.00, 30, 'Membresía mensual estándar'),
    ('Trimestral', 135.00, 90, 'Membresía trimestral con descuento'),
    ('Anual', 500.00, 365, 'Membresía anual con máximo descuento')
ON CONFLICT (name) DO NOTHING;

-- Insertar datos de ejemplo
INSERT INTO members (name, email, phone, registration_date) VALUES
    ('Juan Pérez', 'juan.perez@email.com', '0987654321', '2024-01-15'),
    ('María García', 'maria.garcia@email.com', '0987654322', '2024-02-20'),
    ('Carlos López', 'carlos.lopez@email.com', '0987654323', '2024-03-10')
ON CONFLICT (email) DO NOTHING;

-- Se inserta solo si la clase no existe, para poder ejecutar el script varias veces
INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description)
SELECT v.name, v.instructor, v.schedule_time, v.schedule_days, v.capacity, v.description
FROM (VALUES
    ('Yoga Matutino', 'Ana Martínez', TIME '08:00:00', 'Lunes, Miércoles, Viernes', 20, 'Clase de yoga para principiantes'),
    ('CrossFit', 'Pedro Rodríguez', TIME '18:00:00', 'Martes, Jueves, Sábado', 15, 'Entrenamiento de alta intensidad'),
    ('Pilates', 'Laura Sánchez', TIME '10:00:00', 'Lunes, Miércoles, Viernes', 18, 'Clase de pilates para fortalecimiento')
) AS v(name, instructor, schedule_time, schedule_days, capacity, description)
WHERE NOT EXISTS (SELECT 1 FROM classes c WHERE c.name = v.name);

-- ============================================================
-- Módulos adicionales: Servicios, Casilleros, Rutinas, Dieta,
-- Accesos y Productos. day_of_week: 1 = Lunes ... 7 = Domingo
-- ============================================================

-- Servicios del gimnasio
CREATE TABLE IF NOT EXISTS services (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    duration_minutes INTEGER NOT NULL CHECK (duration_minutes > 0),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Casilleros
CREATE TABLE IF NOT EXISTS lockers (
    id SERIAL PRIMARY KEY,
    number VARCHAR(10) NOT NULL UNIQUE,
    location VARCHAR(100),
    status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (status IN ('available', 'occupied', 'maintenance')),
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    assigned_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Rutinas de ejercicios (cada fila es un ejercicio de una rutina)
CREATE TABLE IF NOT EXISTS routines (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    member_id INTEGER REFERENCES members(id) ON DELETE SET NULL,
    level VARCHAR(20) NOT NULL DEFAULT 'beginner' CHECK (level IN ('beginner', 'intermediate', 'advanced')),
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    exercise VARCHAR(100) NOT NULL,
    sets INTEGER NOT NULL CHECK (sets > 0),
    reps INTEGER NOT NULL CHECK (reps > 0),
    rest_seconds INTEGER DEFAULT 60 CHECK (rest_seconds >= 0),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Alimentación: plan de dieta semanal por miembro
CREATE TABLE IF NOT EXISTS diet_plans (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    day_of_week SMALLINT NOT NULL CHECK (day_of_week BETWEEN 1 AND 7),
    meal_type VARCHAR(20) NOT NULL CHECK (meal_type IN ('breakfast', 'snack_am', 'lunch', 'snack_pm', 'dinner')),
    description TEXT NOT NULL,
    calories INTEGER CHECK (calories >= 0),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, day_of_week, meal_type)
);

-- Accesos (entradas y salidas)
CREATE TABLE IF NOT EXISTS access_logs (
    id SERIAL PRIMARY KEY,
    member_id INTEGER NOT NULL REFERENCES members(id) ON DELETE CASCADE,
    access_type VARCHAR(10) NOT NULL DEFAULT 'entry' CHECK (access_type IN ('entry', 'exit')),
    access_method VARCHAR(20) NOT NULL DEFAULT 'manual' CHECK (access_method IN ('manual', 'card', 'fingerprint', 'qr')),
    access_time TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Productos del gimnasio
CREATE TABLE IF NOT EXISTS products (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    category VARCHAR(20) NOT NULL CHECK (category IN ('supplement', 'drink', 'apparel', 'accessory')),
    price DECIMAL(10, 2) NOT NULL CHECK (price >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    description TEXT,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Datos de ejemplo de los módulos (re-ejecutables)
INSERT INTO services (name, description, price, duration_minutes) VALUES
    ('Entrenador Personal', 'Sesión individual con entrenador', 25.00, 60),
    ('Evaluación Nutricional', 'Valoración y plan alimenticio', 20.00, 45),
    ('Masaje Deportivo', 'Recuperación muscular', 30.00, 40)
ON CONFLICT (name) DO NOTHING;

INSERT INTO lockers (number, location, status) VALUES
    ('A-01', 'Vestidor hombres', 'available'),
    ('A-02', 'Vestidor hombres', 'available'),
    ('B-01', 'Vestidor mujeres', 'available'),
    ('B-02', 'Vestidor mujeres', 'maintenance')
ON CONFLICT (number) DO NOTHING;

UPDATE lockers
SET status = 'occupied', assigned_date = CURRENT_DATE,
    member_id = (SELECT id FROM members WHERE email = 'juan.perez@email.com')
WHERE number = 'A-01' AND member_id IS NULL AND status = 'available'
  AND EXISTS (SELECT 1 FROM members WHERE email = 'juan.perez@email.com');

INSERT INTO routines (name, member_id, level, day_of_week, exercise, sets, reps, rest_seconds)
SELECT v.name, m.id, v.level, v.day_of_week, v.exercise, v.sets, v.reps, v.rest_seconds
FROM (VALUES
    ('Fuerza Torso', 'beginner', 1, 'Press de banca', 4, 10, 90),
    ('Fuerza Torso', 'beginner', 1, 'Remo con barra', 4, 10, 90),
    ('Fuerza Piernas', 'beginner', 3, 'Sentadilla', 4, 12, 120)
) AS v(name, level, day_of_week, exercise, sets, reps, rest_seconds)
JOIN members m ON m.email = 'juan.perez@email.com'
WHERE NOT EXISTS (
    SELECT 1 FROM routines r WHERE r.name = v.name AND r.exercise = v.exercise
);

INSERT INTO diet_plans (member_id, day_of_week, meal_type, description, calories)
SELECT m.id, v.day_of_week, v.meal_type, v.description, v.calories
FROM (VALUES
    (1, 'breakfast', 'Avena con frutas y claras de huevo', 450),
    (1, 'lunch', 'Pechuga a la plancha, arroz integral y ensalada', 650),
    (1, 'dinner', 'Pescado al horno con verduras', 500)
) AS v(day_of_week, meal_type, description, calories)
JOIN members m ON m.email = 'maria.garcia@email.com'
WHERE TRUE
ON CONFLICT (member_id, day_of_week, meal_type) DO NOTHING;

INSERT INTO access_logs (member_id, access_type, access_method, access_time)
SELECT m.id, 'entry', 'card', CURRENT_TIMESTAMP - INTERVAL '2 hours'
FROM members m
WHERE m.email = 'juan.perez@email.com'
  AND NOT EXISTS (SELECT 1 FROM access_logs WHERE member_id = m.id);

INSERT INTO products (name, category, price, stock, description) VALUES
    ('Proteína Whey 1kg', 'supplement', 35.00, 20, 'Proteína de suero sabor vainilla'),
    ('Agua 600ml', 'drink', 1.00, 100, 'Agua purificada'),
    ('Guantes de Entrenamiento', 'accessory', 12.00, 15, 'Guantes con agarre antideslizante'),
    ('Camiseta Dry-Fit', 'apparel', 15.00, 30, 'Camiseta deportiva transpirable')
ON CONFLICT (name) DO NOTHING;

