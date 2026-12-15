
class Formulario {

    constructor() {
        this.puntuacion = 0;

        const boton = document.querySelector("button[type='submit']");

        boton.addEventListener("click", this.analizar.bind(this));
    }

    analizar(event) {

        event.preventDefault();

        const formulario = event.target.form;

        this.dureza = formulario.querySelector('[name="dificultad"]').value;

        this.descripcion = formulario.querySelector('[name="descripcion"]').value;

        this.usuario = formulario.querySelector('[name="nombre"]').value;


        const numero = formulario.querySelector('[name="numero-etapa"]').value;

        const fecha = formulario.querySelector('[name="fecha-etapa"]').value;

        const salida = formulario.querySelector('[name="salida"]').value;

        const llegada = formulario.querySelector('[name="llegada"]').value;

        const tipo = formulario.querySelector('input[name="tipo-etapa"]:checked');

        const hitos = formulario.querySelectorAll('input[name="hitos"]:checked');

        const longitud = formulario.querySelector('[name="longitud"]').value;


        if (numero === "21") {
            this.puntuacion++;
        }

        if (fecha === "2026-09-13") {
            this.puntuacion++;
        }

        if (salida === "carrefour-granada") {
            this.puntuacion++;
        }

        if (llegada === "granada") {
            this.puntuacion++;
        }

        if (tipo !== null && tipo.value === "llana") {
            this.puntuacion++;
        }

        if (longitud === "112") {
            this.puntuacion++;
        }


        if (
            hitos.length === 1 &&
            hitos[0].value === "sprint-intermedio"
        ) {
            this.puntuacion++;
        }

        this.calificar();
    }

    calificar() {

        const formulario = document.querySelector("main form");

        const parrafo = document.createElement("p");

        parrafo.textContent =
            this.usuario + " has obtenido " +
            this.puntuacion + " puntos, la dureza que has asignado a la etapa es " +
            this.dureza + " y tu descripción " +
            this.descripcion;

        formulario.insertAdjacentElement("afterend", parrafo);
    }

}

const formulario = new Formulario();
