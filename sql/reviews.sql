-- sql/reviews.sql
-- Module 4 : Review + Review_Report (relation 1 Review -> N Review_Reports)
-- À exécuter dans phpMyAdmin (base member7, onglet SQL).
--
-- Les clés étrangères vers `users` et `experiences` (modules des autres membres) ne sont
-- volontairement PAS créées ici (elles ont causé l'erreur 1005 la dernière fois).
-- Seule la clé étrangère INTERNE au module (review_reports -> reviews) est créée.
-- La colonne `status` de `reviews` est un ajout par rapport au croquis : elle permet de
-- masquer une review quand un signalement est accepté (règle métier R6).

CREATE TABLE IF NOT EXISTS reviews (
    review_id     INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT NOT NULL,
    experience_id INT NOT NULL,
    rating        TINYINT NOT NULL,
    commentaire   VARCHAR(500) NOT NULL,
    photo         VARCHAR(255) NULL,                                  -- nom du fichier (dossier uploads/reviews/), facultatif
    status        ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_user_experience (user_id, experience_id),   -- R1 : 1 review / user / expérience
    INDEX idx_review_experience (experience_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS review_reports (
    report_id  INT AUTO_INCREMENT PRIMARY KEY,
    review_id  INT NOT NULL,
    user_id    INT NOT NULL,                                          -- l'utilisateur qui signale
    reason     VARCHAR(255) NOT NULL,
    status     ENUM('pending', 'accepted', 'rejected') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_report_review_user (review_id, user_id),            -- R4 : 1 signalement / user / review
    CONSTRAINT fk_report_review FOREIGN KEY (review_id)
        REFERENCES reviews(review_id) ON DELETE CASCADE
) ENGINE=InnoDB;
