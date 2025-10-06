// Funciones generales
function $(selector) {
    return document.querySelector(selector);
}

function $$(selector) {
    return document.querySelectorAll(selector);
}

// Cargar horarios disponibles
function cargarHorarios() {
    const medicoId = $('#medico_id')?.value;
    const fecha = $('#fecha')?.value;
    const contenedor = $('#horariosDisponibles');
    
    if (!medicoId || !fecha || !contenedor) return;
    
    contenedor.innerHTML = '<div class="spinner"></div>';
    
    // Simular carga de horarios (en producción, hacer petición AJAX)
    setTimeout(() => {
        const horarios = generarHorariosDisponibles();
        let html = '';
        
        horarios.forEach(hora => {
            html += `<div class="time-slot" onclick="seleccionarHora('${hora}')">${hora}</div>`;
        });
        
        contenedor.innerHTML = html;
    }, 500);
}

// Generar horarios disponibles
function generarHorariosDisponibles() {
    const horarios = [];
    for (let i = 9; i <= 18; i++) {
        if (i !== 13) { // Excluir hora de almuerzo
            horarios.push(`${i.toString().padStart(2, '0')}:00`);
            horarios.push(`${i.toString().padStart(2, '0')}:30`);
        }
    }
    return horarios;
}

// Seleccionar hora
function seleccionarHora(hora) {
    // Remover selección previa
    $$('.time-slot.selected').forEach(slot => {
        slot.classList.remove('selected');
    });
    
    // Marcar nueva selección
    event.target.classList.add('selected');
    $('#hora').value = hora;
}

// Cambiar estado de cita
function cambiarEstadoCita(citaId, nuevoEstado) {
    if (!confirm(`¿Está seguro de ${nuevoEstado === 'cancelada' ? 'cancelar' : 'confirmar'} esta cita?`)) {
        return;
    }
    
    // En producción, hacer petición AJAX
    const form = document.createElement('form');
    form.method = 'POST';
    form.action = 'ajax/cambiar_estado_cita.php';
    
    const idInput = document.createElement('input');
    idInput.type = 'hidden';
    idInput.name = 'cita_id';
    idInput.value = citaId;
    
    const estadoInput = document.createElement('input');
    estadoInput.type = 'hidden';
    estadoInput.name = 'estado';
    estadoInput.value = nuevoEstado;
    
    form.appendChild(idInput);
    form.appendChild(estadoInput);
    document.body.appendChild(form);
    form.submit();
}

// Validación de formularios
document.addEventListener('DOMContentLoaded', function() {
    // Validar formulario de cita
    const formCita = $('#formCita');
    if (formCita) {
        formCita.addEventListener('submit', function(e) {
            const hora = $('#hora').value;
            if (!hora) {
                e.preventDefault();
                alert('Por favor seleccione una hora para la cita');
            }
        });
    }
    
    // Cerrar alertas automáticamente
    setTimeout(() => {
        $$('.alert').forEach(alert => {
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 300);
        });
    }, 5000);
    
    // Animación de carga de página
    document.body.classList.add('loaded');
});

// Función para imprimir
function imprimirReporte(elementId) {
    const contenido = document.getElementById(elementId).innerHTML;
    const ventana = window.open('', '', 'height=600,width=800');
    
    ventana.document.write('<html><head><title>Reporte Médico</title>');
    ventana.document.write('<link rel="stylesheet" href="assets/css/style.css">');
    ventana.document.write('</head><body>');
    ventana.document.write(contenido);
    ventana.document.write('</body></html>');
    
    ventana.document.close();
    ventana.print();
}

// Gráficos con Canvas (ejemplo básico)
function dibujarGrafico(canvasId, datos) {
    const canvas = document.getElementById(canvasId);
    if (!canvas) return;
    
    const ctx = canvas.getContext('2d');
    const width = canvas.width;
    const height = canvas.height;
    
    // Limpiar canvas
    ctx.clearRect(0, 0, width, height);
    
    // Dibujar gráfico de barras simple
    const barWidth = width / datos.length;
    const maxValue = Math.max(...datos.map(d => d.valor));
    
    datos.forEach((dato, index) => {
        const barHeight = (dato.valor / maxValue) * (height - 40);
        const x = index * barWidth + barWidth * 0.1;
        const y = height - barHeight - 20;
        
        // Dibujar barra
        ctx.fillStyle = '#4A90E2';
        ctx.fillRect(x, y, barWidth * 0.8, barHeight);
        
        // Dibujar etiqueta
        ctx.fillStyle = '#333';
        ctx.font = '12px Arial';
        ctx.textAlign = 'center';
        ctx.fillText(dato.etiqueta, x + barWidth * 0.4, height - 5);
        ctx.fillText(dato.valor, x + barWidth * 0.4, y - 5);
    });
}

// Autocompletar búsqueda
function configurarAutocompletar(inputId, opciones) {
    const input = document.getElementById(inputId);
    if (!input) return;
    
    const contenedor = document.createElement('div');
    contenedor.className = 'autocomplete-items';
    input.parentNode.appendChild(contenedor);
    
    input.addEventListener('input', function() {
        const valor = this.value.toLowerCase();
        contenedor.innerHTML = '';
        
        if (valor.length < 2) return;
        
        const filtradas = opciones.filter(opcion => 
            opcion.toLowerCase().includes(valor)
        );
        
        filtradas.slice(0, 5).forEach(opcion => {
            const item = document.createElement('div');
            item.innerHTML = opcion.replace(new RegExp(valor, 'gi'), match => 
                `<strong>${match}</strong>`
            );
            item.addEventListener('click', function() {
                input.value = opcion;
                contenedor.innerHTML = '';
            });
            contenedor.appendChild(item);
        });
    });
    
    document.addEventListener('click', function(e) {
        if (e.target !== input) {
            contenedor.innerHTML = '';
        }
    });
}

// Notificaciones
function mostrarNotificacion(mensaje, tipo = 'info') {
    const notificacion = document.createElement('div');
    notificacion.className = `notificacion notificacion-${tipo}`;
    notificacion.textContent = mensaje;
    
    document.body.appendChild(notificacion);
    
    setTimeout(() => {
        notificacion.classList.add('mostrar');
    }, 100);
    
    setTimeout(() => {
        notificacion.classList.remove('mostrar');
        setTimeout(() => notificacion.remove(), 300);
    }, 3000);
}

// Exportar funciones para uso global
window.cargarHorarios = cargarHorarios;
window.seleccionarHora = seleccionarHora;
window.cambiarEstadoCita = cambiarEstadoCita;
window.imprimirReporte = imprimirReporte;
window.mostrarNotificacion = mostrarNotificacion;