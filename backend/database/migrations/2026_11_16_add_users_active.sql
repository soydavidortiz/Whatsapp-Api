-- Estado activo/inactivo de usuarios (16/11/2026)
ALTER TABLE `users`
  ADD COLUMN `active` TINYINT(1) NOT NULL DEFAULT 1 AFTER `password_hash`;
