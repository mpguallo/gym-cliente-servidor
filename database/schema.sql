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


-- ============================================================
-- Más datos de ejemplo (re-ejecutables: no duplican registros)
-- ============================================================

-- Miembros
INSERT INTO members (name, email, phone, registration_date, status) VALUES
    ('Ana Torres', 'ana.torres@email.com', '0987654324', '2024-04-05', 'active'),
    ('Luis Mendoza', 'luis.mendoza@email.com', '0987654325', '2024-04-22', 'active'),
    ('Sofía Ramírez', 'sofia.ramirez@email.com', '0987654326', '2024-05-14', 'active'),
    ('Diego Castro', 'diego.castro@email.com', '0987654327', '2024-06-01', 'inactive'),
    ('Valeria Ortiz', 'valeria.ortiz@email.com', '0987654328', '2024-06-18', 'active'),
    ('Andrés Vega', 'andres.vega@email.com', '0987654329', '2024-07-09', 'suspended'),
    ('Camila Herrera', 'camila.herrera@email.com', '0987654330', '2024-08-02', 'active')
ON CONFLICT (email) DO NOTHING;

-- Clases
INSERT INTO classes (name, instructor, schedule_time, schedule_days, capacity, description)
SELECT v.name, v.instructor, v.schedule_time, v.schedule_days, v.capacity, v.description
FROM (VALUES
    ('Zumba', 'Carolina Paz', TIME '19:00:00', 'Lunes, Miércoles', 25, 'Baile fitness de alta energía'),
    ('Spinning', 'Marco Ruiz', TIME '06:30:00', 'Martes, Jueves', 16, 'Ciclismo indoor con intervalos'),
    ('Boxeo', 'Pedro Rodríguez', TIME '20:00:00', 'Lunes, Miércoles, Viernes', 12, 'Técnica y acondicionamiento de boxeo'),
    ('Funcional', 'Laura Sánchez', TIME '17:00:00', 'Martes, Jueves', 20, 'Entrenamiento funcional por circuitos')
) AS v(name, instructor, schedule_time, schedule_days, capacity, description)
WHERE NOT EXISTS (SELECT 1 FROM classes c WHERE c.name = v.name);

-- Pagos
INSERT INTO payments (member_id, membership_type_id, amount, payment_date, payment_method, notes)
SELECT m.id, t.id, v.amount, v.payment_date, v.payment_method, v.notes
FROM (VALUES
    ('juan.perez@email.com', 'Mensual', 50.00, DATE '2026-10-05', 'cash', 'Pago de octubre'),
    ('juan.perez@email.com', 'Mensual', 50.00, DATE '2026-11-05', 'card', 'Pago de noviembre'),
    ('maria.garcia@email.com', 'Trimestral', 135.00, DATE '2026-09-20', 'transfer', 'Plan trimestral'),
    ('carlos.lopez@email.com', 'Anual', 500.00, DATE '2026-03-10', 'card', 'Plan anual con descuento'),
    ('ana.torres@email.com', 'Mensual', 50.00, DATE '2026-12-02', 'cash', NULL),
    ('luis.mendoza@email.com', 'Trimestral', 135.00, DATE '2026-11-22', 'card', NULL),
    ('sofia.ramirez@email.com', 'Mensual', 50.00, DATE '2026-12-08', 'transfer', 'Primera mensualidad'),
    ('valeria.ortiz@email.com', 'Anual', 500.00, DATE '2026-06-18', 'card', NULL),
    ('camila.herrera@email.com', 'Mensual', 50.00, DATE '2026-12-10', 'cash', NULL)
) AS v(email, membership, amount, payment_date, payment_method, notes)
JOIN members m ON m.email = v.email
JOIN membership_types t ON t.name = v.membership
WHERE NOT EXISTS (
    SELECT 1 FROM payments p WHERE p.member_id = m.id AND p.payment_date = v.payment_date
);

-- Servicios
INSERT INTO services (name, description, price, duration_minutes, status) VALUES
    ('Fisioterapia', 'Rehabilitación y prevención de lesiones', 35.00, 50, 'active'),
    ('Plan de Entrenamiento Online', 'Seguimiento mensual por videollamada', 40.00, 30, 'active'),
    ('Sauna', 'Acceso a sauna y área de relajación', 8.00, 20, 'active'),
    ('Medición Corporal', 'Bioimpedancia y control de medidas', 15.00, 25, 'active'),
    ('Clase Privada de Yoga', 'Sesión personalizada de yoga', 28.00, 60, 'inactive')
ON CONFLICT (name) DO NOTHING;

-- Casilleros
INSERT INTO lockers (number, location, status) VALUES
    ('A-03', 'Vestidor hombres', 'available'),
    ('A-04', 'Vestidor hombres', 'available'),
    ('B-03', 'Vestidor mujeres', 'available'),
    ('B-04', 'Vestidor mujeres', 'available'),
    ('C-01', 'Zona de pesas', 'available'),
    ('C-02', 'Zona de pesas', 'maintenance')
ON CONFLICT (number) DO NOTHING;

UPDATE lockers l
SET status = 'occupied', member_id = m.id, assigned_date = v.assigned
FROM (VALUES
    ('A-02', 'carlos.lopez@email.com', DATE '2026-11-20'),
    ('B-01', 'maria.garcia@email.com', DATE '2026-10-15'),
    ('B-03', 'ana.torres@email.com', DATE '2026-12-02'),
    ('A-03', 'luis.mendoza@email.com', DATE '2026-11-22'),
    ('C-01', 'valeria.ortiz@email.com', DATE '2026-09-01')
) AS v(number, email, assigned)
JOIN members m ON m.email = v.email
WHERE l.number = v.number AND l.member_id IS NULL AND l.status = 'available';

-- Rutinas (la plantilla "Full Body Principiante" no tiene miembro)
INSERT INTO routines (name, member_id, level, day_of_week, exercise, sets, reps, rest_seconds, notes)
SELECT v.name, m.id, v.level, v.day_of_week, v.exercise, v.sets, v.reps, v.rest_seconds, v.notes
FROM (VALUES
    ('Full Body Principiante', NULL, 'beginner', 1, 'Sentadilla goblet', 3, 12, 60, 'Plantilla para nuevos miembros'),
    ('Full Body Principiante', NULL, 'beginner', 1, 'Flexiones', 3, 10, 60, NULL),
    ('Full Body Principiante', NULL, 'beginner', 1, 'Plancha (segundos)', 3, 30, 45, NULL),
    ('Hipertrofia Pecho y Tríceps', 'luis.mendoza@email.com', 'intermediate', 2, 'Press inclinado con mancuernas', 4, 10, 90, NULL),
    ('Hipertrofia Pecho y Tríceps', 'luis.mendoza@email.com', 'intermediate', 2, 'Fondos en paralelas', 3, 12, 90, NULL),
    ('Hipertrofia Pecho y Tríceps', 'luis.mendoza@email.com', 'intermediate', 2, 'Extensión de tríceps en polea', 3, 15, 60, NULL),
    ('Cardio HIIT', 'ana.torres@email.com', 'intermediate', 4, 'Burpees', 5, 15, 30, 'Intervalos de 40s trabajo / 20s descanso'),
    ('Cardio HIIT', 'ana.torres@email.com', 'intermediate', 4, 'Saltos de caja', 5, 12, 30, NULL),
    ('Fuerza Avanzada', 'valeria.ortiz@email.com', 'advanced', 5, 'Peso muerto', 5, 5, 180, 'Subir carga cada semana'),
    ('Fuerza Avanzada', 'valeria.ortiz@email.com', 'advanced', 5, 'Dominadas con lastre', 4, 6, 150, NULL)
) AS v(name, email, level, day_of_week, exercise, sets, reps, rest_seconds, notes)
LEFT JOIN members m ON m.email = v.email
WHERE NOT EXISTS (
    SELECT 1 FROM routines r WHERE r.name = v.name AND r.exercise = v.exercise
);

-- Dieta semanal
INSERT INTO diet_plans (member_id, day_of_week, meal_type, description, calories)
SELECT m.id, v.day_of_week, v.meal_type, v.description, v.calories
FROM (VALUES
    ('juan.perez@email.com', 1, 'breakfast', 'Huevos revueltos con pan integral y aguacate', 480),
    ('juan.perez@email.com', 1, 'lunch', 'Arroz, pollo asado y ensalada verde', 700),
    ('juan.perez@email.com', 1, 'dinner', 'Crema de verduras y tortilla de claras', 420),
    ('juan.perez@email.com', 2, 'breakfast', 'Batido de proteína con plátano y avena', 450),
    ('juan.perez@email.com', 2, 'lunch', 'Pasta integral con atún y vegetales', 680),
    ('ana.torres@email.com', 1, 'breakfast', 'Yogur griego con frutos rojos y granola', 350),
    ('ana.torres@email.com', 1, 'snack_am', 'Manzana y puñado de almendras', 180),
    ('ana.torres@email.com', 1, 'lunch', 'Ensalada de quinoa con garbanzos y pollo', 550),
    ('ana.torres@email.com', 1, 'dinner', 'Salmón al horno con espárragos', 480),
    ('ana.torres@email.com', 3, 'breakfast', 'Tostadas integrales con huevo y tomate', 380),
    ('maria.garcia@email.com', 2, 'breakfast', 'Avena con leche de almendras y chía', 420),
    ('maria.garcia@email.com', 2, 'lunch', 'Lentejas con verduras y arroz integral', 600),
    ('maria.garcia@email.com', 2, 'snack_pm', 'Batido verde con espinaca y piña', 150),
    ('luis.mendoza@email.com', 1, 'breakfast', 'Panqueques de avena con miel y fruta', 520),
    ('luis.mendoza@email.com', 1, 'lunch', 'Carne magra, papas cocidas y brócoli', 750),
    ('luis.mendoza@email.com', 1, 'dinner', 'Pollo con arroz y aguacate', 650)
) AS v(email, day_of_week, meal_type, description, calories)
JOIN members m ON m.email = v.email
WHERE TRUE
ON CONFLICT (member_id, day_of_week, meal_type) DO NOTHING;

-- Accesos (fechas fijas para poder re-ejecutar el script)
INSERT INTO access_logs (member_id, access_type, access_method, access_time, notes)
SELECT m.id, v.access_type, v.access_method, v.access_time, v.notes
FROM (VALUES
    ('juan.perez@email.com', 'entry', 'card', TIMESTAMP '2026-12-14 06:45:00', NULL),
    ('juan.perez@email.com', 'exit', 'card', TIMESTAMP '2026-12-14 08:10:00', NULL),
    ('maria.garcia@email.com', 'entry', 'fingerprint', TIMESTAMP '2026-12-14 07:30:00', NULL),
    ('maria.garcia@email.com', 'exit', 'fingerprint', TIMESTAMP '2026-12-14 08:50:00', NULL),
    ('ana.torres@email.com', 'entry', 'qr', TIMESTAMP '2026-12-14 17:55:00', 'Clase de funcional'),
    ('carlos.lopez@email.com', 'entry', 'card', TIMESTAMP '2026-12-13 18:20:00', NULL),
    ('carlos.lopez@email.com', 'exit', 'card', TIMESTAMP '2026-12-13 19:45:00', NULL),
    ('luis.mendoza@email.com', 'entry', 'manual', TIMESTAMP '2026-12-13 10:05:00', 'Olvidó su tarjeta'),
    ('sofia.ramirez@email.com', 'entry', 'qr', TIMESTAMP '2026-12-12 07:00:00', NULL),
    ('valeria.ortiz@email.com', 'entry', 'fingerprint', TIMESTAMP '2026-12-12 19:10:00', NULL),
    ('valeria.ortiz@email.com', 'exit', 'fingerprint', TIMESTAMP '2026-12-12 20:40:00', NULL),
    ('camila.herrera@email.com', 'entry', 'card', TIMESTAMP '2026-12-11 16:30:00', NULL)
) AS v(email, access_type, access_method, access_time, notes)
JOIN members m ON m.email = v.email
WHERE NOT EXISTS (
    SELECT 1 FROM access_logs a
    WHERE a.member_id = m.id AND a.access_time = v.access_time AND a.access_type = v.access_type
);

-- Productos
INSERT INTO products (name, category, price, stock, description, status) VALUES
    ('Creatina Monohidratada 300g', 'supplement', 28.00, 25, 'Creatina pura sin sabor', 'active'),
    ('BCAA 2:1:1 Frutos Rojos', 'supplement', 24.00, 18, 'Aminoácidos ramificados', 'active'),
    ('Barra de Proteína', 'supplement', 2.50, 80, 'Barra de 20g de proteína', 'active'),
    ('Bebida Isotónica 500ml', 'drink', 1.50, 120, 'Bebida con electrolitos', 'active'),
    ('Shaker 700ml', 'accessory', 6.00, 40, 'Vaso mezclador con tapa', 'active'),
    ('Banda Elástica de Resistencia', 'accessory', 9.00, 22, 'Set de 3 bandas', 'active'),
    ('Toalla Deportiva', 'accessory', 7.50, 35, 'Toalla de microfibra', 'active'),
    ('Short de Entrenamiento', 'apparel', 18.00, 28, 'Short ligero con bolsillos', 'active'),
    ('Pre-entreno 300g', 'supplement', 32.00, 0, 'Sin stock por el momento', 'inactive')
ON CONFLICT (name) DO NOTHING;

-- ============================================================
-- Módulo Instructores
-- ============================================================
CREATE TABLE IF NOT EXISTS instructors (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    specialization VARCHAR(100),
    hire_date DATE NOT NULL DEFAULT CURRENT_DATE,
    status VARCHAR(20) DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO instructors (name, email, phone, specialization, hire_date, status) VALUES
    ('Ana Martínez', 'ana.martinez@gimnasio.com', '0987654331', 'Yoga', '2023-01-15', 'active'),
    ('Pedro Rodríguez', 'pedro.rodriguez@gimnasio.com', '0987654332', 'CrossFit y Boxeo', '2023-02-20', 'active'),
    ('Laura Sánchez', 'laura.sanchez@gimnasio.com', '0987654333', 'Pilates y Funcional', '2023-03-10', 'active'),
    ('Carolina Paz', 'carolina.paz@gimnasio.com', '0987654334', 'Zumba', '2024-01-08', 'active'),
    ('Marco Ruiz', 'marco.ruiz@gimnasio.com', '0987654335', 'Spinning', '2024-03-18', 'active'),
    ('Esteban Cruz', 'esteban.cruz@gimnasio.com', '0987654336', 'Musculación', '2022-09-05', 'inactive')
ON CONFLICT (email) DO NOTHING;

-- ============================================================
-- Usuarios y roles (acceso al sistema)
-- Roles: 'admin' (todo) y 'receptionist' (opera el día a día, sin eliminar ni administrar catálogos).
-- Las contraseñas se guardan con password_hash (bcrypt), nunca en texto plano.
-- Usuarios de demostración (cámbielos antes de usar el sistema en serio):
--   admin@gimnasio.com     / Admin123!
--   recepcion@gimnasio.com / Recepcion123!
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL CHECK (role IN ('admin', 'receptionist')),
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'inactive')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO users (name, email, password_hash, role) VALUES
    ('Administrador', 'admin@gimnasio.com', '$2y$10$Yt7ZP1SCJC4fUhVpIrTxF.r/kG2pWQ.oZn1VC0LXzfDKHAsmAGr8K', 'admin'),
    ('Recepción', 'recepcion@gimnasio.com', '$2y$10$eoXANYrjqzHKQYIPleSrf.QBb9tW3oaKMnv.MXqZLBXtewVSk6KwC', 'receptionist')
ON CONFLICT (email) DO NOTHING;
