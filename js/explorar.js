// Los huecos de la página (los id de explorar.php)
const lista    = document.getElementById('lista');
const estado   = document.getElementById('estado');
const campoQ   = document.getElementById('q');
const campoCat = document.getElementById('categoria');

const MESES = ['ENE', 'FEB', 'MAR', 'ABR', 'MAY', 'JUN',
               'JUL', 'AGO', 'SEP', 'OCT', 'NOV', 'DIC'];

// Crea un elemento con clase y texto (textContent: nunca interpreta HTML)
function crear(etiqueta, clase, texto) {
    const el = document.createElement(etiqueta);
    el.className = clase;
    if (texto !== undefined) el.textContent = texto;
    return el;
}

// Crea UNA tarjeta a partir de UN evento del JSON (mismas clases que index.php)
function crearTarjeta(ev) {
    const [, mes, dia] = ev.fecha.split('-');

    const tarjeta = crear('article', 'evento');

    const fecha = crear('div', 'fecha-evento');
    fecha.append(crear('span', 'dia', dia), crear('span', 'mes', MESES[Number(mes) - 1]));

    const info = crear('div', 'informacion-evento');

    const superior = crear('div', 'evento-superior');
    superior.append(
        crear('h2', '', ev.titulo),
        crear('span', 'categoria', ev.categoria ?? 'Sin categoría')
    );
    info.append(superior);

    if (ev.hora) {                              
        info.append(crear('div', 'hora', '▣ ' + ev.hora));
    }
    if (ev.descripcion) {                       
        info.append(crear('p', 'descripcion', ev.descripcion));
    }

    tarjeta.append(fecha, info);
    return tarjeta;
}

// Pinta la lista completa
function pintar(datos) {
    lista.replaceChildren();
    const buscando = datos.filtros.q !== '' || datos.filtros.categoria !== 0;

    if (datos.total === 0) {
        estado.textContent = buscando ? 'Sin resultados para tu búsqueda.'
                                      : 'Aún no tienes eventos registrados.';
        return;
    }
    const s = datos.total === 1 ? '' : 's';     // singular o plural
    estado.textContent = `${datos.total} evento${s} `
                       + (buscando ? `encontrado${s}` : `registrado${s}`);
    datos.eventos.forEach(ev => lista.append(crearTarjeta(ev)));
}

async function cargarEventos() {
    const params = new URLSearchParams({ q: campoQ.value.trim(), categoria: campoCat.value });
    estado.textContent = 'Cargando eventos…';

    try {
        const res = await fetch('api.php?' + params);    // 1 · pedir

        if (res.status === 401) {                        // 2 · revisar
            estado.innerHTML = 'Tu sesión terminó. <a href="login.php">Inicia sesión</a> de nuevo.';
            lista.replaceChildren();
            return;
        }
        if (!res.ok) {
            throw new Error('La API respondió ' + res.status);
        }

        const datos = await res.json();                  // 3 · convertir
        pintar(datos);                                   // 4 · pintar
    } catch (error) {
        // Sin red, servidor caído o JSON roto
        console.error(error);
        estado.textContent = 'No se pudieron cargar los eventos. Intenta de nuevo más tarde.';
        lista.replaceChildren();
    }
}

// Espera 300 ms a que dejes de teclear antes de pedir
let espera;
campoQ.addEventListener('input', () => {
    clearTimeout(espera);
    espera = setTimeout(cargarEventos, 300);
});
campoCat.addEventListener('change', cargarEventos);

// Si presionan Enter, que no se recargue la página
document.getElementById('filtros').addEventListener('submit', e => e.preventDefault());

cargarEventos();                                        // primera carga