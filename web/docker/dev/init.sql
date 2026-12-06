-- Base de datos aparte para los tests (RefreshDatabase la vacía en cada ejecución).
CREATE DATABASE IF NOT EXISTS motos_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON motos_test.* TO 'motos'@'%';
FLUSH PRIVILEGES;
