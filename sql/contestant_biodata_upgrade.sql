ALTER TABLE contestants
    ADD COLUMN photo_path VARCHAR(255) NULL AFTER representing,
    ADD COLUMN hometown VARCHAR(255) NULL AFTER photo_path,
    ADD COLUMN talent VARCHAR(255) NULL AFTER hometown,
    ADD COLUMN advocacy VARCHAR(255) NULL AFTER talent,
    ADD COLUMN biography TEXT NULL AFTER advocacy;

