<?php
/**
 * Funciones auxiliares del sistema.
 */

/**
 * Cuenta los días hábiles (Lunes a Sábado) entre dos fechas, excluyendo domingos.
 * No excluye feriados.
 *
 * @param string $fecha_desde  Fecha de inicio en formato Y-m-d (ej: la fecha de vencimiento)
 * @param string $fecha_hasta  Fecha de fin en formato Y-m-d (ej: la fecha de pago)
 * @return int  Días hábiles. Negativo = pagado antes del vencimiento. Cero = mismo día.
 */
function dias_habiles_entre($fecha_desde, $fecha_hasta) {
    $dt_desde = new DateTime($fecha_desde);
    $dt_hasta = new DateTime($fecha_hasta);
    $dt_desde->setTime(0, 0, 0);
    $dt_hasta->setTime(0, 0, 0);

    $diff = $dt_desde->diff($dt_hasta);
    $total_dias = (int)$diff->format('%r%a'); // positivo = tardó, negativo = adelantó

    // Si no hubo atraso, no hay domingos que descontar
    if ($total_dias <= 0) {
        return $total_dias;
    }

    // Contar los domingos dentro del rango (fecha_desde+1 hasta fecha_hasta)
    $domingos = 0;
    $current = clone $dt_desde;
    $current->modify('+1 day');
    while ($current <= $dt_hasta) {
        if ($current->format('N') == 7) { // ISO 8601: 7 = domingo
            $domingos++;
        }
        $current->modify('+1 day');
    }

    return $total_dias - $domingos;
}
