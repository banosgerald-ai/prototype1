DROP PROCEDURE IF EXISTS sp_check_scoring_completion;
DELIMITER $$
CREATE PROCEDURE sp_check_scoring_completion(IN p_pageant_id INT)
BEGIN
    DECLARE v_judge_count INT DEFAULT 0;
    DECLARE v_contestant_count INT DEFAULT 0;
    DECLARE v_criteria_count INT DEFAULT 0;
    DECLARE v_expected_scores INT DEFAULT 0;
    DECLARE v_actual_scores INT DEFAULT 0;

    SELECT COUNT(*)
    INTO v_judge_count
    FROM judge_assignments
    WHERE pageant_id = p_pageant_id;

    SELECT COUNT(*)
    INTO v_contestant_count
    FROM contestants
    WHERE pageant_id = p_pageant_id;

    SELECT COUNT(*)
    INTO v_criteria_count
    FROM criteria c
    INNER JOIN rounds r ON r.id = c.round_id
    WHERE r.pageant_id = p_pageant_id;

    SET v_expected_scores = v_judge_count * v_contestant_count * v_criteria_count;

    SELECT COUNT(DISTINCT CONCAT_WS('-', judge_id, contestant_id, criteria_id))
    INTO v_actual_scores
    FROM judge_scores
    WHERE pageant_id = p_pageant_id;

    SELECT
        v_judge_count AS judge_count,
        v_contestant_count AS contestant_count,
        v_criteria_count AS criteria_count,
        v_expected_scores AS expected_scores,
        v_actual_scores AS actual_scores,
        CASE
            WHEN v_expected_scores > 0 AND v_actual_scores >= v_expected_scores THEN 'COMPLETE'
            ELSE 'INCOMPLETE'
        END AS completion_status;
END$$
DELIMITER ;
