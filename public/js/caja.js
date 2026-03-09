document.addEventListener('DOMContentLoaded', () => {
    const btnExportar = document.getElementById('exportar-pdf-caja');
    if (!btnExportar) return;

    btnExportar.addEventListener('click', function () {
        // Obtenemos los datos pasados desde PHP a nivel global (window.datosPDF)
        const datosPDF = window.cajaConfig.datosPDF || [];
        const fechaDesde = window.cajaConfig.fechaDesde;
        const fechaHasta = window.cajaConfig.fechaHasta;

        // --- DATOS DEL RESUMEN DEL PERIODO ---
        const totalCobrado = window.cajaConfig.totalCobrado;
        const totalPrestado = window.cajaConfig.totalPrestado;
        const diferencia = window.cajaConfig.diferencia;

        if (datosPDF.length === 0) {
            alert("No hay movimientos en este rango de fechas para exportar.");
            return;
        }

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ orientation: 'p', unit: 'pt', format: 'a4' });
        const titulo = `Reporte de Caja (Desde ${fechaDesde} hasta ${fechaHasta})`;

        // Cabeceras del PDF
        const head = [['Fecha', 'Concepto', 'Registrado por', 'Ingreso', 'Egreso']];

        // Cuerpo del PDF
        const body = datosPDF.map(fila => {
            let fecha = new Date(fila.fecha).toLocaleString('es-AR', {
                day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
            });

            let concepto = fila.concepto;
            if (fila.cliente_nombre) {
                let nombreCompleto = fila.cliente_apellido + ', ' + fila.cliente_nombre;
                if (fila.pago_id) {
                    concepto = "Pago de cuota: " + nombreCompleto;
                } else if (fila.prestamo_id) {
                    concepto = "Nuevo Préstamo: " + nombreCompleto;
                }
            }

            let usuario = fila.nombre_usuario;

            let ingreso = (fila.tipo_movimiento === 'ingreso')
                ? new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(fila.monto)
                : '';

            let egreso = (fila.tipo_movimiento === 'egreso')
                ? new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' }).format(fila.monto)
                : '';

            return [fecha, concepto, usuario, ingreso, egreso];
        });

        // Generar la tabla en el PDF
        doc.autoTable({
            head: head,
            body: body,
            styles: { cellPadding: 5, fontSize: 8 },
            headStyles: { fillColor: [30, 41, 59], textColor: [203, 213, 225], fontSize: 9 },
            columnStyles: {
                3: { halign: 'right' },
                4: { halign: 'right' }
            },
            margin: { top: 110, right: 40, bottom: 40, left: 40 },
            didDrawPage: function (data) {
                // Título
                doc.setFontSize(16);
                doc.text(titulo, doc.internal.pageSize.getWidth() / 2, 40, { align: 'center' });
                doc.setFontSize(10);
                doc.text("Generado el: " + new Date().toLocaleString('es-AR'), 40, 55);

                // --- SECCIÓN DE RESUMEN EN EL PDF ---
                doc.setDrawColor(0);
                doc.setFillColor(240, 240, 240);
                doc.rect(40, 65, 515, 35, 'F');

                doc.setFontSize(10);
                doc.setFont("helvetica", "bold");

                doc.setTextColor(22, 163, 74);
                doc.text(`Cobrado: $${totalCobrado}`, 50, 85);

                doc.setTextColor(220, 38, 38);
                doc.text(`Prestado: $${totalPrestado}`, 200, 85);

                doc.setTextColor(0, 0, 0);
                doc.text(`Diferencia: $${diferencia}`, 380, 85);
            },
            startY: 110
        });

        doc.output('dataurlnewwindow');
    });
});
