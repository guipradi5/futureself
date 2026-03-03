CREATE TABLE IF NOT EXISTS `letters` (
  `id`         INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `subject`    VARCHAR(255)     NOT NULL DEFAULT 'Carta para mi futuro yo',
  `body`       LONGTEXT         NOT NULL,
  `to_email`   VARCHAR(255)     NOT NULL,
  `send_date`  DATE             NOT NULL COMMENT 'Fecha en la que se enviará el correo',
  `sent`       TINYINT(1)       NOT NULL DEFAULT 0 COMMENT '0 = pendiente, 1 = enviada',
  `sent_at`    DATETIME         NULL     DEFAULT NULL COMMENT 'Fecha y hora real de envío',
  `created_at` DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_send_date_sent` (`send_date`, `sent`)
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci
  COMMENT='Cartas programadas para enviar en el futuro';
