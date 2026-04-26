DROP PROCEDURE IF EXISTS sp_get_pageant_results;
DELIMITER $$
CREATE PROCEDURE sp_get_pageant_results(IN p_pageant_id INT)
BEGIN
    DECLARE v_final_round_order INT DEFAULT NULL;

    SELECT MAX(round_order)
    INTO v_final_round_order
    FROM rounds
    WHERE pageant_id = p_pageant_id;

    WITH judge_round_totals AS (
        SELECT
            js.contestant_id,
            r.round_order,
            js.judge_id,
            SUM((js.score / 10) * c.percentage) AS weighted_total
        FROM judge_scores js
        INNER JOIN criteria c ON c.id = js.criteria_id
        INNER JOIN rounds r ON r.id = js.round_id
        WHERE js.pageant_id = p_pageant_id
        GROUP BY js.contestant_id, r.round_order, js.judge_id
    )
    SELECT
        c.id AS contestant_id,
        c.contestant_number,
        c.full_name AS contestant_name,
        ROUND(COALESCE(AVG(CASE WHEN jrt.round_order = 1 THEN jrt.weighted_total END), 0), 2) AS preliminary_score,
        ROUND(
            COALESCE(
                AVG(
                    CASE
                        WHEN v_final_round_order IS NOT NULL
                         AND v_final_round_order > 1
                         AND jrt.round_order = v_final_round_order
                        THEN jrt.weighted_total
                    END
                ),
                0
            ),
            2
        ) AS final_score,
        ROUND(
            COALESCE(AVG(CASE WHEN jrt.round_order = 1 THEN jrt.weighted_total END), 0)
            +
            COALESCE(
                AVG(
                    CASE
                        WHEN v_final_round_order IS NOT NULL
                         AND v_final_round_order > 1
                         AND jrt.round_order = v_final_round_order
                        THEN jrt.weighted_total
                    END
                ),
                0
            ),
            2
        ) AS total_score,
        DENSE_RANK() OVER (
            ORDER BY
                ROUND(
                    COALESCE(AVG(CASE WHEN jrt.round_order = 1 THEN jrt.weighted_total END), 0)
                    +
                    COALESCE(
                        AVG(
                            CASE
                                WHEN v_final_round_order IS NOT NULL
                                 AND v_final_round_order > 1
                                 AND jrt.round_order = v_final_round_order
                                THEN jrt.weighted_total
                            END
                        ),
                        0
                    ),
                    2
                ) DESC,
                c.contestant_number ASC
        ) AS rank_position
    FROM contestants c
    LEFT JOIN judge_round_totals jrt ON jrt.contestant_id = c.id
    WHERE c.pageant_id = p_pageant_id
    GROUP BY c.id, c.contestant_number, c.full_name
    ORDER BY total_score DESC, c.contestant_number ASC;
END$$
DELIMITER ;
