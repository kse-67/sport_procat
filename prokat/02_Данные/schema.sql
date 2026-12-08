PRAGMA foreign_keys=ON;
CREATE TABLE categories(id INTEGER PRIMARY KEY, name TEXT UNIQUE NOT NULL);
CREATE TABLE equipment(
    id INTEGER PRIMARY KEY, 
    category_id INTEGER NOT NULL REFERENCES categories(id), 
    name TEXT NOT NULL, 
    description TEXT NOT NULL DEFAULT '', 
    price REAL NOT NULL CHECK(price>0), 
    quantity INTEGER NOT NULL CHECK(quantity>=0), 
    active INTEGER NOT NULL DEFAULT 1,
    image TEXT DEFAULT ''
);
CREATE TABLE users(id INTEGER PRIMARY KEY, name TEXT NOT NULL, email TEXT UNIQUE NOT NULL, password_hash TEXT NOT NULL, role TEXT NOT NULL CHECK(role IN ('customer','admin')));
CREATE TABLE bookings(id INTEGER PRIMARY KEY, user_id INTEGER NOT NULL REFERENCES users(id), equipment_id INTEGER NOT NULL REFERENCES equipment(id), date_from TEXT NOT NULL, date_to TEXT NOT NULL, quantity INTEGER NOT NULL CHECK(quantity>0), status TEXT NOT NULL DEFAULT 'new', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP);
CREATE INDEX idx_equipment_category ON equipment(category_id);
CREATE INDEX idx_equipment_active ON equipment(active);