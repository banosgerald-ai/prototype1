CREATE TABLE IF NOT EXISTS judge_activity (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judge_id INT NOT NULL,
    pageant_id INT NOT NULL,
    current_contestant_id INT DEFAULT NULL,
    status ENUM('waiting', 'scoring', 'finished') NOT NULL DEFAULT 'waiting',
    last_update TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_judge_pageant_activity (judge_id, pageant_id),
    CONSTRAINT fk_judge_activity_judge FOREIGN KEY (judge_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_judge_activity_pageant FOREIGN KEY (pageant_id) REFERENCES pageants(id) ON DELETE CASCADE,
    CONSTRAINT fk_judge_activity_contestant FOREIGN KEY (current_contestant_id) REFERENCES contestants(id) ON DELETE SET NULL
);
