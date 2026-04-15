-- Función MySQL: dias_atraso_habiles
-- Cuenta los días entre dos fechas excluyendo domingos (días hábiles Lun-Sáb).
-- Ejecutar una sola vez en la base de datos a0040079_presta.

DROP FUNCTION IF EXISTS dias_atraso_habiles;

DELIMITER $$

CREATE FUNCTION dias_atraso_habiles(fecha_desde DATE, fecha_hasta DATE)
RETURNS INT
DETERMINISTIC
BEGIN
    DECLARE total_dias INT;
    DECLARE semanas_completas INT;
    DECLARE dias_restantes INT;
    DECLARE domingos INT;
    DECLARE i INT;
    DECLARE check_date DATE;

    SET total_dias = DATEDIFF(fecha_hasta, fecha_desde);

    -- Si no hay atraso (cero o negativo), devolver tal cual
    IF total_dias <= 0 THEN
        RETURN total_dias;
    END IF;

    -- Cada semana completa tiene exactamente 1 domingo
    SET semanas_completas = FLOOR(total_dias / 7);
    SET dias_restantes = total_dias MOD 7;
    SET domingos = semanas_completas;

    -- Verificar los días residuales buscando domingos (DAYOFWEEK = 1 en MySQL)
    SET i = 1;
    WHILE i <= dias_restantes DO
        SET check_date = DATE_ADD(fecha_desde, INTERVAL (semanas_completas * 7 + i) DAY);
        IF DAYOFWEEK(check_date) = 1 THEN
            SET domingos = domingos + 1;
        END IF;
        SET i = i + 1;
    END WHILE;

    RETURN total_dias - domingos;
END$$

DELIMITER ;

-- Pruebas de verificación:
-- SELECT dias_atraso_habiles('2026-04-13', '2026-04-20');  -- 7 días calendario → 6 días hábiles
-- SELECT dias_atraso_habiles('2026-04-14', '2026-04-14');  -- mismo día → 0
-- SELECT dias_atraso_habiles('2026-04-18', '2026-04-20');  -- Sáb→Lun → 1 día hábil
-- SELECT dias_atraso_habiles('2026-04-06', '2026-04-20');  -- 14 días → 12 días hábiles
