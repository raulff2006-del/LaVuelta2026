
class Etapa {

    constructor() {
        this.xml = null;

        $("#archivoXML").on("change", () => {
            this.cargarArchivo();
        });
    }

    cargarArchivo() {
        const archivo = document.getElementById("archivoXML").files[0];

        if (!archivo) return;

        const lector = new FileReader();

        lector.onload = () => {
            const parser = new DOMParser();
            this.xml = parser.parseFromString(lector.result, "application/xml");

            if (this.xml.getElementsByTagName("parsererror").length > 0) {
                alert("Error al leer el XML");
                return;
            }

            this.procesarXML();
        };

        lector.readAsText(archivo);
    }

generarInformacionGeneral() {
    const seccion = $("<section>");
    seccion.append($("<h3>").text("Datos"));

    const lista = $("<ul>");

    lista.append($("<li>").text(
        "Longitud: " + this.xml.getElementsByTagNameNS("*", "longitud")[0].textContent + " km"
    ));

    lista.append($("<li>").text(
        "Desnivel: " + this.xml.getElementsByTagNameNS("*", "desnivel")[0].textContent + " m"
    ));

    const salida = this.xml.getElementsByTagNameNS("*", "salida")[0];
    const meta = this.xml.getElementsByTagNameNS("*", "meta")[0];

    const longitudSalida = salida.getElementsByTagNameNS("*", "longitud")[0].textContent;
    const latitudSalida = salida.getElementsByTagNameNS("*", "latitud")[0].textContent;

    const longitudMeta = meta.getElementsByTagNameNS("*", "longitud")[0].textContent;
    const latitudMeta = meta.getElementsByTagNameNS("*", "latitud")[0].textContent;

    lista.append($("<li>").text(
        "Coordenadas de salida: " + longitudSalida + ", " + latitudSalida
    ));

    lista.append($("<li>").text(
        "Coordenadas de meta: " + longitudMeta + ", " + latitudMeta
    ));

    const tiempo = this.xml.getElementsByTagNameNS("*", "tiempo")[0].textContent;

    lista.append($("<li>").text(
        "Tiempo del ganador: " + tiempo
    ));

    seccion.append(lista);

    seccion.append($("<h4>").text("Referencias"));

    const referencias = $("<ul>");

    const enlaces = this.xml.getElementsByTagNameNS("*", "referencia");

    for (let referencia of enlaces) {
        const url = referencia.textContent.trim();

        const enlace = $("<a>")
            .attr("href", url)
            .attr("target", "_blank")
            .text(url);

        referencias.append($("<li>").append(enlace));
    }

    seccion.append(referencias);

    $("main").append(seccion);
}

generarClasificaciones() {

    const seccion = $("<section>");

    seccion.append($("<h3>").text("Clasificaciones"));

    const crearClasificacion = (nombre, titulo, tipo) => {

        const contenedor = this.xml.getElementsByTagNameNS("*", nombre)[0];

        seccion.append($("<h4>").text(titulo));

        const lista = $("<ol>");

        const participantes = contenedor.getElementsByTagNameNS("*", tipo);

        for (let participante of participantes) {

            const posicion = participante.getAttribute("posicion");

            const nombreParticipante = participante.getElementsByTagNameNS("*", "nombre")[0].textContent;

            const tiempo = participante.getElementsByTagNameNS("*", "tiempo")[0].textContent;

            const diferencia = participante.getElementsByTagNameNS("*", "diferencia")[0].textContent;

            let texto = nombreParticipante;

            // Comprobar si es una clasificación de corredores
            const equipo = participante.getElementsByTagNameNS("*", "equipoC")[0];

            if (equipo) {
                texto += " - " + equipo.textContent;
            }

            texto += " - Tiempo: " + tiempo;
            texto += " - Diferencia: " + diferencia;

            lista.append(
                $("<li>").text(texto)
            );
        }

        seccion.append(lista);
    };

    crearClasificacion(
        "clasificacionEtapa",
        "Clasificación de etapa",
        "corredor"
    );

    crearClasificacion(
        "clasificacionGeneral",
        "Clasificación general",
        "corredor"
    );

    crearClasificacion(
        "clasificacionEquipos",
        "Clasificación general por equipos",
        "equipo"
    );

    $("main").append(seccion);
}

generarMultimedia() {

    const seccion = $("<section>");

    seccion.append($("<h3>").text("Multimedia"));

    // Fotografías
    const fotografias = this.xml.getElementsByTagNameNS("*", "fotografia");

    for (let fotografia of fotografias) {

        const ruta = fotografia.textContent.trim();

        const imagen = $("<img>")
            .attr("src", ruta)
            .attr("alt", "Fotografía de la etapa");

        seccion.append(imagen);
    }

    // Vídeos
    const videos = this.xml.getElementsByTagNameNS("*", "video");

    for (let video of videos) {

        const ruta = video.textContent.trim();

        const elementoVideo = $("<video>")
            .attr("controls", true)
            .attr("width", "640");

        const source = $("<source>")
            .attr("src", ruta)
            .attr("type", "video/mp4");

        elementoVideo.append(source);

        seccion.append(elementoVideo);
    }

    // Audios
    const sonidos = this.xml.getElementsByTagNameNS("*", "sonido");

    for (let sonido of sonidos) {

        const ruta = sonido.textContent.trim();

        const elementoAudio = $("<audio>")
            .attr("controls", true);

        const source = $("<source>")
            .attr("src", ruta)
            .attr("type", "audio/mpeg");

        elementoAudio.append(source);

        seccion.append(elementoAudio);
    }

    $("main").append(seccion);
}

generarAltimetria() {

    const seccion = $("<section>");

    seccion.append($("<h3>").text("Altimetría"));

    const imagen = $("<img>")
        .attr("src", "xml/altimetria.svg")
        .attr("alt", "Gráfico de altimetría de la etapa");

    seccion.append(imagen);

    $("main").append(seccion);
}





    actualizarTitulo() {
        const numero = this.xml.getElementsByTagNameNS("*", "numero")[0].textContent;
        const fecha = this.xml.getElementsByTagNameNS("*", "fecha")[0].textContent;

        const salida = this.xml.getElementsByTagNameNS("*", "salida")[0];
        const meta = this.xml.getElementsByTagNameNS("*", "meta")[0];

        const lugarSalida = salida.getElementsByTagNameNS("*", "lugar")[0].textContent;
        const lugarMeta = meta.getElementsByTagNameNS("*", "lugar")[0].textContent;

        $("main h2").text(
            "Etapa " + numero + ": " + lugarSalida + " a " + lugarMeta + " (" + fecha + ")"
        );
    }

    limpiarSelector() {
        $("label[for='archivoXML']").remove();
        $("#archivoXML").remove();
    }

    procesarXML() {
        this.actualizarTitulo();
        this.generarInformacionGeneral();
        this.generarClasificaciones();
        this.generarMultimedia();
        this.generarAltimetria();

        const cargador = new CargadorKML("xml/etapa.kml");
        cargador.leerArchivoKML();

        this.limpiarSelector();
    }
}

class CargadorKML {

    constructor(ruta) {
        this.ruta_kml = ruta;
        this.xml = null;
        this.puntos_kml = [];
        this.salida = null;
    }

    leerArchivoKML() {
        fetch(this.ruta_kml)
            .then(function(respuesta) {
                if (!respuesta.ok) {
                    throw new Error("Error " + respuesta.status);
                }
                return respuesta.text();
            })
            .then(function(texto) {
                this.xml = new DOMParser().parseFromString(texto, "application/xml");
                this.procesarArchivoKML();
                this.insertarCapaKML();
            }.bind(this))
            .catch(function() {
                const seccion = $("<section>");
                seccion.append($("<h3>").text("Mapa dinámico"));
                seccion.append($("<p>").text("No se ha podido cargar el archivo KML."));
                $("main").append(seccion);
            });
    }

    procesarArchivoKML() {
        this.puntos_kml = [];

        const lugares = this.xml.getElementsByTagName("Placemark");

        for (let lugar of lugares) {

            // Se ignora el Placemark del trazado (LineString): solo interesan los puntos
            if (lugar.getElementsByTagName("Point").length === 0) {
                continue;
            }

            const texto = lugar.getElementsByTagName("coordinates")[0].textContent.trim();
            const partes = texto.split(",");

            this.puntos_kml.push({
                nombre: lugar.getElementsByTagName("name")[0].textContent,
                longitud: parseFloat(partes[0]),
                latitud: parseFloat(partes[1])
            });
        }

        this.salida = this.puntos_kml[0];
    }

    insertarCapaKML() {
        const seccion = $("<section>");
        seccion.append($("<h3>").text("Mapa dinámico"));

        const contenedor = $("<div>");
        seccion.append(contenedor);
        $("main").append(seccion);

        if (typeof L === "undefined") {
            seccion.append($("<p>").text("No se ha podido cargar la biblioteca de mapas."));
            return;
        }

        const mapa = L.map(contenedor[0]).setView(
            [this.salida.latitud, this.salida.longitud], 13
        );

        L.tileLayer("https://tile.openstreetmap.org/{z}/{x}/{y}.png", {
            maxZoom: 19,
            attribution: "&copy; OpenStreetMap contributors"
        }).addTo(mapa);

        L.marker([this.salida.latitud, this.salida.longitud])
            .addTo(mapa)
            .bindPopup(this.salida.nombre);

        const coordenadas = this.puntos_kml.map(function(p) {
            return [p.latitud, p.longitud];
        });

        const linea = L.polyline(coordenadas, { color: "red" }).addTo(mapa);

        mapa.fitBounds(linea.getBounds());
    }
}

$(document).ready(function() {
    const etapa = new Etapa();
});
