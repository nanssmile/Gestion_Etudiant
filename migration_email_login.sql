ALTER TABLE users CHANGE username email VARCHAR(150) NOT NULL;
UPDATE users SET email = 'admin@example.com' WHERE email = 'admin';
