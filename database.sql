-- ============================================================================
-- Antigravity Social Platform — MySQL / MariaDB Schema & Seed Data
-- Compatible with XAMPP / WAMP / LAMP (MySQL 5.7+ / MariaDB 10.4+)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `antigravity`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `antigravity`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `tethers`;
DROP TABLE IF EXISTS `anchors`;
DROP TABLE IF EXISTS `boosts`;
DROP TABLE IF EXISTS `posts`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- 1. Users Table
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(32) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `bio` VARCHAR(280) NOT NULL DEFAULT '',
  `avatar_color` VARCHAR(16) NOT NULL DEFAULT '#00F5D4',
  `avatar_ring` VARCHAR(24) NOT NULL DEFAULT 'ring-cyan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Posts Table (Spatial 2D Coordinates + Ephemeral Drift Support)
-- ----------------------------------------------------------------------------
CREATE TABLE `posts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `content` TEXT NOT NULL,
  `image_path` VARCHAR(255) NULL DEFAULT NULL,
  `vibe_tag` ENUM('#Tech', '#Design', '#Campus', '#Music', '#DeepThoughts') NOT NULL DEFAULT '#DeepThoughts',
  `gravity_score` INT NOT NULL DEFAULT 0,
  `pos_x` FLOAT NOT NULL DEFAULT 0,
  `pos_y` FLOAT NOT NULL DEFAULT 0,
  `is_ephemeral` TINYINT(1) NOT NULL DEFAULT 0,
  `expires_at` DATETIME NULL DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_posts_user_id` (`user_id`),
  KEY `idx_posts_vibe_tag` (`vibe_tag`),
  KEY `idx_posts_gravity` (`gravity_score`),
  KEY `idx_posts_expires_at` (`expires_at`),
  CONSTRAINT `fk_posts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Boosts Table (One Boost per User per Post)
-- ----------------------------------------------------------------------------
CREATE TABLE `boosts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `post_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_boosts_user_post` (`user_id`, `post_id`),
  KEY `idx_boosts_post_id` (`post_id`),
  CONSTRAINT `fk_boosts_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_boosts_post`
    FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Anchors Table (Bookmarks / Saved to Orbit Dock)
-- ----------------------------------------------------------------------------
CREATE TABLE `anchors` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `post_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_anchors_user_post` (`user_id`, `post_id`),
  KEY `idx_anchors_post_id` (`post_id`),
  CONSTRAINT `fk_anchors_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_anchors_post`
    FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tethers Table (Threaded Replies Linked to Parent Post)
-- ----------------------------------------------------------------------------
CREATE TABLE `tethers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `post_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `content` VARCHAR(400) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tethers_post_id` (`post_id`),
  KEY `idx_tethers_user_id` (`user_id`),
  CONSTRAINT `fk_tethers_post`
    FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_tethers_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Seed Data: Demo Orbiters & 10 Realistic Floating Posts
-- Note: Seed user password hash corresponds to "password" (or register a new account in register.php).
-- ============================================================================

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `bio`, `avatar_color`, `avatar_ring`) VALUES
(1, 'nova_orbit', 'nova@antigravity.space', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Spatial UI explorer & creative coder. Drifting somewhere between WebGL shaders and late-night espresso.', '#00F5D4', 'ring-cyan'),
(2, 'kael_synth', 'kael@antigravity.space', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Modular synth tinkerer, campus radio DJ, and collector of ambient field recordings.', '#FF9E00', 'ring-amber'),
(3, 'lyra_ux', 'lyra@antigravity.space', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Designing calmer interfaces that feel weightless instead of infinite doomscrolls.', '#7B2CBF', 'ring-violet'),
(4, 'orion_dev', 'orion@antigravity.space', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'CS senior building distributed toys in PHP, C++, and vanilla JS. Sleep is optional during finals.', '#3A86FF', 'ring-blue');

INSERT INTO `posts` (`id`, `user_id`, `content`, `image_path`, `vibe_tag`, `gravity_score`, `pos_x`, `pos_y`, `is_ephemeral`, `expires_at`, `created_at`) VALUES
(1, 1, 'What if social media didn''t force every thought into a single vertical conveyor belt? Spatial canvases let ideas sit beside each other like constellations.', NULL, '#Design', 24, 240, 170, 0, NULL, NOW() - INTERVAL 5 HOUR),
(2, 4, 'Just replaced a 180KB animation library with 90 lines of requestAnimationFrame + translate3d(). 60fps silky drag inertia with zero dependencies.', NULL, '#Tech', 31, 680, 140, 0, NULL, NOW() - INTERVAL 4 HOUR),
(3, 2, 'Recorded rain hitting the engineering quad skylight at 2 AM and ran it through a tape delay. Instant focus soundtrack for debugging.', NULL, '#Music', 18, 1120, 210, 0, NULL, NOW() - INTERVAL 3 HOUR),
(4, 3, 'Unpopular opinion: glassmorphism only works when the background has depth and restraint. One subtle radial nebula beats ten neon gradients.', NULL, '#Design', 27, 420, 440, 0, NULL, NOW() - INTERVAL 2 HOUR),
(5, 4, 'Free leftover cold brew and bagels outside Science Hall B-204 until the physics lab starts. Come grab fuel before your afternoon lecture!', NULL, '#Campus', 14, 910, 480, 1, NOW() + INTERVAL 20 HOUR, NOW() - INTERVAL 90 MINUTE),
(6, 1, 'Sometimes the best ideas show up when you drift slightly outside your usual cluster. Serendipity needs room to wander.', NULL, '#DeepThoughts', 35, 1340, 430, 0, NULL, NOW() - INTERVAL 75 MINUTE),
(7, 2, 'Tonight''s late-night campus FM set: Boards of Canada, Tycho, and unreleased student synth demos starting at 23:00 UTC.', NULL, '#Music', 21, 1180, 720, 1, NOW() + INTERVAL 22 HOUR, NOW() - INTERVAL 50 MINUTE),
(8, 3, 'Micro-interaction detail of the day: cards gently repelling neighbors on hover makes a crowded canvas feel alive and tactile.', NULL, '#Design', 19, 190, 690, 0, NULL, NOW() - INTERVAL 40 MINUTE),
(9, 4, 'Tip for PHP + MySQL builds: always enable PDO::ATTR_EMULATE_PREPARES = false and use utf8mb4 so emojis and coordinates never silently break.', NULL, '#Tech', 29, 700, 740, 0, NULL, NOW() - INTERVAL 25 MINUTE),
(10, 1, 'If your timeline is an orbit instead of a ladder, popularity doesn''t bury quiet brilliance—it just gives it a softer glow.', NULL, '#DeepThoughts', 42, 1480, 180, 0, NULL, NOW() - INTERVAL 10 MINUTE);

INSERT INTO `boosts` (`user_id`, `post_id`) VALUES
(1, 2), (1, 6), (2, 1), (2, 10), (3, 1), (3, 9), (4, 10);

INSERT INTO `anchors` (`user_id`, `post_id`) VALUES
(1, 4), (1, 9), (2, 6), (3, 10);

INSERT INTO `tethers` (`post_id`, `user_id`, `content`, `created_at`) VALUES
(1, 3, 'Exactly! Spatial memory is way stronger than scroll memory—you remember *where* an idea lived.', NOW() - INTERVAL 4 HOUR),
(1, 4, 'Clustering by vibe tag makes discovery feel like walking around a gallery instead of reading a receipt.', NOW() - INTERVAL 3 HOUR),
(2, 1, 'translate3d GPU compositing + damping factor around 0.92 feels so crisp on trackpads too.', NOW() - INTERVAL 2 HOUR),
(6, 2, 'Best thoughts always happen at the boundary between two clusters.', NOW() - INTERVAL 35 MINUTE),
(10, 3, 'Softer glow > loud engagement bait. Love this.', NOW() - INTERVAL 5 MINUTE);
