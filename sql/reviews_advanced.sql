-- sql/reviews_advanced.sql
-- Module 4 : fonctionnalités avancées (à exécuter UNE SEULE FOIS, après reviews.sql et reviews_add_photo.sql)
--   * Modération automatique : une review contenant un mot interdit est marquée "à vérifier"
--   * Catégorie de signalement (spam, offensive, fake, off_topic, other)
-- Si phpMyAdmin répond "Duplicate column name", c'est que ce script a déjà été exécuté : rien à refaire.

ALTER TABLE reviews
    ADD COLUMN flagged     TINYINT(1)   NOT NULL DEFAULT 0 AFTER status,
    ADD COLUMN flag_reason VARCHAR(100) NULL AFTER flagged;

ALTER TABLE review_reports
    ADD COLUMN category ENUM('spam', 'offensive', 'fake', 'off_topic', 'other') NOT NULL DEFAULT 'other' AFTER reason;
