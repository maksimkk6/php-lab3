CREATE TABLE users (
    id               INT          NOT NULL AUTO_INCREMENT,
    login            VARCHAR(50)  NOT NULL,
    password_hash    VARCHAR(255) NOT NULL,
    bg_color         CHAR(7)      NOT NULL DEFAULT '#ffffff',
    font_color       CHAR(7)      NOT NULL DEFAULT '#000000',
    remember_token   CHAR(64)     NULL,
    remember_expires DATETIME     NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_login (login),
    KEY idx_users_token (remember_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
