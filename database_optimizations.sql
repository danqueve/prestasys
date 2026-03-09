-- Optimizaciones de Base de Datos para PrestaSys

-- Índices para la tabla 'prestamos'
-- Se filtra muy a menudo por estado y cliente_id
ALTER TABLE prestamos ADD INDEX idx_estado (estado);
ALTER TABLE prestamos ADD INDEX idx_cliente_id (cliente_id);

-- Índices para la tabla 'cuotas'
-- Se usan mucho para verificar mora (estado y fechas)
ALTER TABLE cuotas ADD INDEX idx_cuota_estado (estado);
ALTER TABLE cuotas ADD INDEX idx_cuota_prestamo (prestamo_id);
ALTER TABLE cuotas ADD INDEX idx_fecha_vencimiento (fecha_vencimiento);

-- Índices para la tabla 'pagos'
-- Se usan para reportes de caja por fecha
ALTER TABLE pagos ADD INDEX idx_fecha_pago (fecha_pago);
ALTER TABLE pagos ADD INDEX idx_cuota_id (cuota_id);

-- Índices para 'movimientos_caja'
ALTER TABLE movimientos_caja ADD INDEX idx_movimiento_fecha (fecha);
ALTER TABLE movimientos_caja ADD INDEX idx_tipo_movimiento (tipo_movimiento);
