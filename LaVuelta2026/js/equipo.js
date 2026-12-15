class Ciclista {
    constructor(dorsal, nacionalidad, nombre, apellidos, fechaNacimiento) {
        this.dorsal = dorsal;
        this.nacionalidad = nacionalidad;
        this.nombre = nombre;
        this.apellidos = apellidos;
        this.fechaNacimiento = fechaNacimiento;
    }

    getNombreCompleto() {
        return this.nombre + " - " + this.apellidos;
    }

    getDorsal() {
        return this.dorsal;
    }

    getInformacionAdicional() {
        return this.fechaNacimiento + ", " + this.nacionalidad;
    }
}

class Equipo{
    constructor(nombre,codigo, pais){
        this.nombre=nombre;
        this.codigo=codigo;
        this.pais=pais;
    }
    rellenarAtributos(){
        this.director="Imanol Erviti";
        this.categoria="UCI WorldTeam" ;
        this.paginaWeb="https://www.lavuelta.es/es/equipo/NCI/netcompany-ineos-cycling-team";
    }
    datosBasicos(){
        return this.nombre+ " ("+ this.codigo+")";

    }
    getPais(){
        return this.pais;
    }
    getInformacionSecundaria(){
        return `
            <ul>
                <li>Director: ${this.director}</li>
                <li>Categoria: ${this.categoria}</li>
            </ul>
        `;
    }
    getPaginaWeb(){
        const seccion=document.querySelector("main section");
        const parrafo = document.createElement("p");

        const enlace = document.createElement("a");
        enlace.href=this.paginaWeb;
        enlace.textContent="Página oficial del equipo";
        parrafo.appendChild(enlace);
        seccion.appendChild(parrafo);
    }
    async leerEquipo() {
        const respuesta = await fetch("js/lavuelta.json");
        const datos = await respuesta.json();

        const equipoLeido = datos.equipos.find(
            equipo => equipo.codigo_uci === this.codigo
        );

        if (equipoLeido) {
            this.alinearCiclistas(equipoLeido.corredores);
            this.mostrarAlineacion();
        } else {
            console.error("No se ha encontrado el equipo.");
        }
    }
    alinearCiclistas(corredores) {
        this.alineacion = [];

        corredores.forEach(corredor => {
            const ciclista = new Ciclista(
                corredor.dorsal,
                corredor.nacionalidad,
                corredor.nombre,
                corredor.apellidos,
                corredor.fecha_nacimiento
            );

            this.alineacion.push(ciclista);
        });

        this.alineacion.sort(
            (ciclista1, ciclista2) =>
                ciclista1.getDorsal() - ciclista2.getDorsal()
        );
    }

    mostrarAlineacion() {
        const seccion = document.querySelector("#alineacion");

        this.alineacion.forEach(ciclista => {
            const articulo = document.createElement("article");

            const encabezado = document.createElement("h3");
            encabezado.textContent = ciclista.getNombreCompleto().toUpperCase();

            const imagen = document.createElement("img");
            imagen.src = "multimedia/icono_ciclista.png";
            imagen.width = 128;
            imagen.height = 128;
            imagen.alt = "Icono de ciclista " + ciclista.getNombreCompleto();

            const dorsal = document.createElement("p");
            dorsal.textContent = "Dorsal: " + ciclista.getDorsal();

            const informacion = document.createElement("p");
            informacion.textContent = ciclista.getInformacionAdicional();

            articulo.appendChild(encabezado);
            articulo.appendChild(imagen);
            articulo.appendChild(dorsal);
            articulo.appendChild(informacion);

            seccion.appendChild(articulo);
        });
    }

}
const equipo = new Equipo("NETCOMPANY INEOS CYCLING TEAM","IGD","Gran Bretaña");
equipo.rellenarAtributos();

const seccionEquipo = document.createElement("section");

const encabezado = document.createElement("h3");

encabezado.textContent = equipo.datosBasicos() + " - " + equipo.getPais();

seccionEquipo.appendChild(encabezado);

seccionEquipo.insertAdjacentHTML("beforeend",equipo.getInformacionSecundaria());


const encabezadoEquipo = document.querySelector("main h2");

encabezadoEquipo.insertAdjacentElement("afterend", seccionEquipo);


equipo.getPaginaWeb();
equipo.leerEquipo();
